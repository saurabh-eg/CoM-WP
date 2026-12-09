"""Page-weight and server-time check for the site's key pages (no Lighthouse needed).

Usage: python tools/measure.py <label>   -> prints a table and writes reports/<label>.json
"""
import gzip, json, re, statistics, sys, time, urllib.request
from html.parser import HTMLParser
from urllib.parse import urljoin, urlparse

SITE = "http://concept-of-mathematics.local"
PAGES = {"Home": "/", "Courses": "/courses/", "Course": "/courses/class-12-jee-full-batch-hindi/", "Contact": "/contact/"}
HEADERS = {"User-Agent": "Mozilla/5.0 measure.py", "Accept-Encoding": "gzip"}


def fetch(url):
    start = time.perf_counter()
    with urllib.request.urlopen(urllib.request.Request(url, headers=HEADERS), timeout=30) as r:
        first_byte = time.perf_counter() - start
        raw = r.read()
        body = gzip.decompress(raw) if r.headers.get("Content-Encoding") == "gzip" else raw
        return first_byte, len(raw), body, r.headers


class Assets(HTMLParser):
    def __init__(self):
        super().__init__()
        self.css, self.js, self.blocking, self.inline_css, self.images, self.in_head, self._style = [], [], [], 0, 0, True, False

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "body":
            self.in_head = False
        elif tag == "link" and "stylesheet" in (a.get("rel") or "") and a.get("href"):
            self.css.append(a["href"])
            if a.get("media", "all") in ("all", "screen", ""):
                self.blocking.append(a["href"])
        elif tag == "script" and a.get("src"):
            self.js.append(a["src"])
            if self.in_head and "defer" not in a and "async" not in a and a.get("type") != "module":
                self.blocking.append(a["src"])
        elif tag == "img":
            self.images += 1
        elif tag == "style":
            self._style = True

    def handle_endtag(self, tag):
        self._style = False if tag == "style" else self._style

    def handle_data(self, data):
        if self._style:
            self.inline_css += len(data.encode())


def measure(path):
    url = SITE + path
    ttfbs = [fetch(url)[0] for _ in range(5)]
    _, html_wire, body, headers = fetch(url)
    p = Assets()
    p.feed(body.decode("utf-8", "replace"))
    size = lambda urls: sum(fetch(urljoin(url, u))[1] for u in urls)
    external = sorted({urlparse(urljoin(url, u)).netloc for u in p.css + p.js} - {urlparse(SITE).netloc})
    return {
        "ttfb_ms": round(statistics.median(ttfbs) * 1000),
        "html_kb": round(html_wire / 1024, 1),
        "css_files": len(p.css), "css_kb": round(size(p.css) / 1024, 1), "inline_css_kb": round(p.inline_css / 1024, 1),
        "js_files": len(p.js), "js_kb": round(size(p.js) / 1024, 1),
        "render_blocking": len(p.blocking),
        "requests": 1 + len(p.css) + len(p.js) + p.images,
        "external_hosts": external,
        "cache": headers.get("X-Cache") or headers.get("Cache-Control") or "-",
    }


if __name__ == "__main__":
    label = sys.argv[1] if len(sys.argv) > 1 else "run"
    results = {name: measure(path) for name, path in PAGES.items()}
    cols = ["ttfb_ms", "html_kb", "css_files", "css_kb", "inline_css_kb", "js_files", "js_kb", "render_blocking", "requests"]
    print(f"{'page':10}" + "".join(f"{c:>16}" for c in cols))
    for name, r in results.items():
        print(f"{name:10}" + "".join(f"{r[c]:>16}" for c in cols), " ", ", ".join(r["external_hosts"]) or "")
    with open(f"reports/{label}.json", "w", encoding="utf-8") as f:
        json.dump(results, f, indent=1)
