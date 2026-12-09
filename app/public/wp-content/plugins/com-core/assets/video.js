// Click-to-play YouTube: swap the poster button for the real player only when asked.
document.addEventListener('click', (event) => {
	const button = event.target.closest('.com-video__play');
	if (!button) return;

	const player = document.createElement('iframe');
	player.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(button.dataset.video)}?autoplay=1&rel=0`;
	player.title = button.dataset.title;
	player.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
	player.allowFullscreen = true;
	button.replaceWith(player);
});
