"""Builds the Elementor page templates (home, about, contact) as JSON. Usage: python make_templates.py <out-dir>"""
import json, secrets, sys

out = sys.argv[1]
uid = lambda: secrets.token_hex(4)[:7]
px = lambda n: {"unit": "px", "size": n, "sizes": []}
pct = lambda n: {"unit": "%", "size": n, "sizes": []}
box = lambda t, r, b, l: {"unit": "px", "top": str(t), "right": str(r), "bottom": str(b), "left": str(l), "isLinked": False}
gap = lambda n: {"column": str(n), "row": str(n), "unit": "px", "isLinked": True}
NAVY, AMBER, INK, MUTED, WHITE, MUTED_ON_NAVY = "#14213D", "#F59E0B", "#1C231F", "#5B6170", "#FFFFFF", "rgba(255,255,255,0.78)"
UPLOADS = "/wp-content/uploads/2026/12/"
MEDIA = {"sir_class": (66, "sir-teaching-class.webp"), "sir_board": (67, "sir-at-the-board.webp"),
         "play": (76, "google-play-badge-trim.png"), "app": (84, "app-showcase.webp")}
PLAY_URL = "https://play.google.com/store/apps/details?id=com.conceptofmathematics.app"
PHONE, WHATSAPP, EMAIL = "+91 77391 16319", "https://wa.me/917739116319", "saurabhcsbs@gmail.com"
ADDRESS = "Chhoti Khanjarpur, Bhagalpur, Bihar 812002"


def container(children, inner=False, **s):
    base = {"content_width": "boxed", "flex_direction": "column", "flex_gap": gap(20)}
    return {"id": uid(), "elType": "container", "isInner": inner, "settings": {**base, **s}, "elements": children}

def row(children, inner=True, **s):
    return container(children, inner=inner, content_width="full", **{"flex_direction": "row", "flex_direction_mobile": "column", **s})

def col(children, width, **s):
    return container(children, inner=True, content_width="full", width=pct(width), width_mobile=pct(100), **s)

def grid(children, cols, cols_mobile=1, gap_px=24, **s):
    return container(children, inner=True, content_width="full", container_type="grid",
                     grid_columns_grid={"unit": "fr", "size": cols, "sizes": []},
                     grid_columns_grid_mobile={"unit": "fr", "size": cols_mobile, "sizes": []},
                     grid_rows_grid={"unit": "fr", "size": 1, "sizes": []},
                     grid_gaps={"column": str(gap_px), "row": str(gap_px), "unit": "px", "isLinked": True}, **s)

def widget(widget_type, **s):
    return {"id": uid(), "elType": "widget", "widgetType": widget_type, "isInner": False, "settings": s, "elements": []}

def heading(text, tag="h2", size=34, mobile=None, color=None, **s):
    s = {"title": text, "header_size": tag, "typography_typography": "custom", "typography_font_size": px(size),
         "typography_font_weight": "700", "typography_line_height": {"unit": "em", "size": 1.2, "sizes": []}, **s}
    if mobile: s["typography_font_size_mobile"] = px(mobile)
    if color: s["title_color"] = color
    else: s["__globals__"] = {"title_color": "globals/colors?id=primary"}
    return widget("heading", **s)

def eyebrow(text, color=None):
    return widget("heading", title=text, header_size="p", typography_typography="custom", typography_font_size=px(13),
                  typography_font_weight="600", typography_text_transform="uppercase", typography_letter_spacing=px(1.5),
                  title_color=color or "#A8741A")

def text(html, color=None, size=18, **s):
    s = {"editor": html, "typography_typography": "custom", "typography_font_size": px(size), **s}
    if color: s["text_color"] = color
    return widget("text-editor", **s)

def link(url):
    return {"url": url, "is_external": "on" if url.startswith("http") else "", "nofollow": ""}

def button(label, url, style="amber"):
    s = {"text": label, "link": link(url), "typography_typography": "custom", "typography_font_size": px(16),
         "typography_font_weight": "600", "border_radius": box(10, 10, 10, 10), "text_padding": box(14, 26, 14, 26)}
    s.update({
        "amber": {"background_color": AMBER, "button_text_color": NAVY, "button_background_hover_color": "#FBBF24", "hover_color": NAVY},
        "navy": {"background_color": NAVY, "button_text_color": WHITE, "button_background_hover_color": "#0B1529", "hover_color": "#FBBF24"},
        "ghost": {"background_color": "rgba(0,0,0,0)", "button_text_color": WHITE, "border_border": "solid",
                  "border_width": box(1, 1, 1, 1), "border_color": "rgba(255,255,255,0.45)", "text_padding": box(13, 25, 13, 25),
                  "button_background_hover_color": "rgba(255,255,255,0.08)", "hover_color": "#FBBF24"},
    }[style])
    return widget("button", **s)

def image(key, alt_size="large", radius=16, shadow=False, url=None, width=None, **s):
    mid, file = MEDIA[key]
    s = {"image": {"id": mid, "url": UPLOADS + file, "source": "library"}, "image_size": alt_size,
         "image_border_radius": box(radius, radius, radius, radius), "align": "left", **s}
    if width: s["width"] = px(width)
    else: s["width"] = pct(100)
    if url: s.update(link_to="custom", link=link(url))
    if shadow: s.update(image_box_shadow_box_shadow_type="yes",
                        image_box_shadow_box_shadow={"horizontal": 0, "vertical": 24, "blur": 48, "spread": -12, "color": "rgba(20,33,61,0.35)"})
    return widget("image", **s)

def play_badge():
    return image("play", alt_size="full", radius=8, url=PLAY_URL, width=170)

def icon_list(items, icon="fas fa-check", color=AMBER, text_color=INK, size=17):
    def item(t):
        label, url, ico = (t + (None, None))[:3] if isinstance(t, tuple) else (t, None, None)
        ico = ico or icon
        it = {"_id": uid(), "text": label, "selected_icon": {"value": ico, "library": "fa-brands" if ico.startswith("fab") else "fa-solid"}}
        if url: it["link"] = link(url)
        return it
    return widget("icon-list", icon_list=[item(t) for t in items], icon_color=color, text_color=text_color, space_between=px(14),
                  icon_size=px(16), icon_typography_typography="custom", icon_typography_font_size=px(size))

def card(navy=False, pad=32):
    return dict(background_background="classic", background_color=NAVY if navy else WHITE,
                border_border="" if navy else "solid", border_width=box(1, 1, 1, 1), border_color="#E1DFD3",
                border_radius=box(14, 14, 14, 14), padding=box(pad, pad, pad, pad), padding_mobile=box(24, 20, 24, 20))

def section(children, top=80, bottom=40, **s):
    return container(children, padding=box(top, 24, bottom, 24), padding_mobile=box(round(top * .65), 16, round(bottom * .65), 16), **s)

def band(children, bg, top=88, bottom=88, **s):
    """Full-bleed coloured band with boxed content."""
    return container(children, background_background="classic", background_color=bg,
                     padding=box(top, 24, bottom, 24), padding_mobile=box(56, 16, 56, 16), **s)

def section_head(title, more=None, sub=None):
    left = [heading(title, size=34, mobile=26)]
    if sub: left.append(text(f"<p>{sub}</p>", color=MUTED, size=17))
    items = [container(left, inner=True, content_width="full", flex_gap=gap(6))]
    if more: items.append(heading(more[0], tag="p", size=16, color=NAVY, link=link(more[1]), typography_font_weight="600", _flex_size="none"))
    return row(items, flex_justify_content="space-between", flex_align_items="flex-end", flex_align_items_mobile="flex-start", flex_gap=gap(12))

def stat(number, label):
    return container([heading(number, tag="p", size=44, mobile=34),
                      text(f"<p>{label}</p>", color=MUTED, size=16)], inner=True, content_width="full", flex_gap=gap(2))

def cta_band(title, body, label, url):
    return section([container([
        heading(title, size=30, mobile=24, color=WHITE),
        text(f"<p>{body}</p>", color=MUTED_ON_NAVY),
        row([button(label, url), button("Chat on WhatsApp", WHATSAPP, "ghost")], flex_direction_mobile="row", flex_wrap="wrap", flex_gap=gap(12)),
    ], inner=True, content_width="full", flex_align_items="flex-start", background_background="classic", background_color=NAVY,
       border_radius=box(16, 16, 16, 16), padding=box(48, 48, 48, 48), padding_mobile=box(32, 24, 32, 24))], top=40, bottom=0)

def grade_card(title, body):
    return container([heading(title, tag="h3", size=22), text(f"<p>{body}</p>", size=17)], inner=True, content_width="full",
                     flex_gap=gap(8), **card())

APP_FEATURES = ["Recorded lectures for every chapter, picking up where you stopped",
                "Chapter tests with your score, accuracy and rank the moment you finish",
                "A worked solution for every question",
                "The first lecture of every chapter is free"]

def app_band(title="Your batch, in your pocket"):
    return band([row([
        col([eyebrow("The app", color=AMBER),
             heading(title, size=40, mobile=30, color=WHITE),
             text("<p>Sir's lectures and tests are in the Concept of Mathematics app for Android. "
                  "Sign in with Google and start with the free lectures.</p>", color=MUTED_ON_NAVY),
             icon_list(APP_FEATURES, text_color=WHITE),
             container([play_badge()], inner=True, content_width="full", padding=box(8, 0, 0, 0))], 50, flex_gap=gap(18)),
        col([image("app", alt_size="full", radius=0)], 50),
    ], flex_gap=gap(48), flex_align_items="center")], NAVY)

home = [
    band([row([
        col([eyebrow("Maths coaching in Bhagalpur", color=AMBER),
             heading("Aaj se, maths aasaan.", tag="h1", size=60, mobile=40, color=WHITE),
             text("<p>Class 12 and JEE maths with Sanjeet Sir, in class at Chhoti Khanjarpur and in the app. "
                  "Taught in Hindi, English or both.</p>", color=MUTED_ON_NAVY, size=20, typography_font_size_mobile=px(18)),
             row([button("See the courses", "/courses/"), button("Enquire now", "/contact/", "ghost")],
                 flex_direction_mobile="row", flex_wrap="wrap", flex_gap=gap(12), padding=box(8, 0, 0, 0))], 52, flex_gap=gap(18)),
        col([image("sir_class", shadow=True)], 48),
    ], flex_gap=gap(56), flex_align_items="center")], NAVY, top=80, bottom=80),
    section([grid([stat("30", "recorded lectures"), stat("15.8 h", "of teaching"), stat("5", "chapters of calculus"),
                   stat("3", "mediums: Hindi, English, Bilingual")], 4, cols_mobile=2, gap_px=24)],
            top=48, bottom=48, border_border="solid", border_width=box(0, 0, 1, 0), border_color="#E1DFD3"),
    section([section_head("Full batches", ("All courses →", "/courses/"), "Every chapter of the year, with tests and solutions."),
             widget("com-course-cards", kind="batch", number=3, columns="3", columns_tablet="2", columns_mobile="1")], top=80, bottom=24),
    section([section_head("Or just one chapter", sub="Pay for the chapter you need. Access for a year."),
             widget("com-course-cards", kind="course", number=4, columns="4", columns_tablet="2", columns_mobile="1")], top=40, bottom=80),
    band([section_head("Watch a free lecture first", sub="The first lecture of every chapter is free, here and in the app."),
          widget("com-free-lectures", number=4, columns="2", columns_mobile="1")], "#F1EFE6", top=80, bottom=80, flex_gap=gap(28)),
    app_band(),
    section([row([
        col([image("sir_board")], 46),
        col([eyebrow("Your teacher"),
             heading("Sanjeet Sir", size=40, mobile=30),
             text("<p>Sanjeet Suman teaches every batch himself, concept first and every step on the board, "
                  "so formulas make sense instead of being memorised.</p>"),
             icon_list(["Class 11, Class 12 and JEE Main & Advanced", "Offline classes at the institute",
                        "Hindi, English and Bilingual batches"]),
             container([button("About Sir", "/about/", "navy")], inner=True, content_width="full", padding=box(8, 0, 0, 0))], 54, flex_gap=gap(16)),
    ], flex_gap=gap(56), flex_align_items="center")], top=96, bottom=40),
    section([heading("Who it's for", size=34, mobile=26),
             grid([grade_card("Class 11", "Build the foundation: sets, relations and functions, trigonometry, limits and the start of calculus."),
                   grade_card("Class 12", "Boards and JEE together: calculus, vectors, 3D geometry and probability."),
                   grade_card("JEE Main &amp; Advanced", "For Class 12 students and droppers: JEE-level problem solving and full tests.")], 3)],
            top=40, bottom=0, flex_gap=gap(28)),
    cta_band("Come and see a class", "Visit the institute in Chhoti Khanjarpur, or send an enquiry and Sir will get back to you.",
             "Send an enquiry", "/contact/"),
]

about = [
    section([row([
        col([eyebrow("About us"),
             heading("One teacher. Every student known by name.", tag="h1", size=46, mobile=32),
             text("<p>Concept of Mathematics is a maths coaching institute in Chhoti Khanjarpur, Bhagalpur, run by "
                  "<strong>Sanjeet Suman</strong>, known to his students as Sanjeet Sir. He teaches every class himself: "
                  "Class 11, Class 12, and JEE Main &amp; Advanced, including droppers.</p>", size=19)], 55, flex_gap=gap(16)),
        col([image("sir_board", shadow=True)], 45),
    ], flex_gap=gap(56), flex_align_items="center")], top=72, bottom=56),
    section([row([
        col([heading("How Sir teaches", size=26),
             icon_list(["Concepts first, so formulas make sense instead of being memorised",
                        "Every step worked on the board, at the pace of the class",
                        "A test after every chapter, with a worked solution for each question",
                        "Doubts cleared in class, not left for later"])], 55, **card()),
        col([heading("Batches in your language", size=26, color=WHITE),
             text("<p>Every batch is taught in one medium, so you learn in the language you think in.</p>", color=MUTED_ON_NAVY),
             icon_list(["Hindi medium", "English medium", "Bilingual (Hinglish)"], icon="fas fa-caret-up", text_color=WHITE)],
            45, **card(navy=True)),
    ], flex_gap=gap(24))], top=0, bottom=80),
    app_band("Beyond the classroom: the app"),
    cta_band("Come and see a class", "Visit the institute in Chhoti Khanjarpur, or send an enquiry and Sir will get back to you.",
             "Send an enquiry", "/contact/"),
]

contact = [
    section([eyebrow("Contact"),
             heading("Visit us, call or send an enquiry", tag="h1", size=46, mobile=32),
             text("<p>Questions about batches, timings or fees? Call or WhatsApp Sir, or send an enquiry and he will get back to you.</p>", size=19)],
            top=72, bottom=40, flex_gap=gap(14)),
    section([row([
        col([heading("Send an enquiry", size=26), widget("shortcode", shortcode="[com_enquiry_form]")], 55, **card()),
        col([heading("The institute", size=26),
             icon_list([(ADDRESS, None, "fas fa-map-marker-alt"),
                        (PHONE, "tel:" + PHONE.replace(" ", ""), "fas fa-phone"),
                        ("Chat on WhatsApp", WHATSAPP, "fab fa-whatsapp"),
                        (EMAIL, "mailto:" + EMAIL, "fas fa-envelope")], color=NAVY),
             widget("google_maps", address=ADDRESS, zoom=px(15), height=px(300), border_radius=box(12, 12, 12, 12)),
             text("<p><strong>Study from home?</strong> Lectures and tests are in the app.</p>", size=16),
             play_badge()], 45, **card()),
    ], flex_gap=gap(24))], top=0, bottom=0),
]

for name, title, content in [("home", "CoM: Home", home), ("about", "CoM: About", about), ("contact", "CoM: Contact", contact)]:
    with open(f"{out}/{name}.json", "w", encoding="utf-8") as f:
        json.dump({"content": content, "page_settings": [], "version": "0.4", "title": title, "type": "page"}, f, ensure_ascii=False, indent=1)
print("ok")
