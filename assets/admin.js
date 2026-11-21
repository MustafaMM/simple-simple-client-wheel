(() => {
    const profile = document.querySelector('[data-sscw-profile]');
    if (!profile || !window.wp?.media) return;

    const imageId = profile.querySelector('[data-sscw-image-id]');
    const imageURL = profile.querySelector('[data-sscw-image-url]');
    const thumb = profile.querySelector('[data-sscw-thumb]');
    const media = window.wp.media({ library: { type: 'image' }, multiple: false });

    media.on('select', () => {
        const image = media.state().get('selection').first()?.toJSON();
        if (!image) return;
        imageId.value = image.id;
        imageURL.value = '';
        thumb.src = image.sizes?.thumbnail?.url || image.url;
        thumb.hidden = false;
    });
    profile.querySelector('[data-sscw-pick]').addEventListener('click', () => media.open());
    profile.querySelector('[data-sscw-clear]').addEventListener('click', () => {
        imageId.value = '';
        imageURL.value = '';
        thumb.removeAttribute('src');
        thumb.hidden = true;
    });
})();
