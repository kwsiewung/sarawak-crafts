(function () {
    const input = document.querySelector('[data-product-image-input]');
    const preview = document.querySelector('[data-product-image-preview]');
    if (!input || !preview) {
        return;
    }

    const image = preview.querySelector('img');
    let objectUrl;
    input.addEventListener('change', function () {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }
        preview.hidden = true;
        image.removeAttribute('src');
        const file = input.files[0];
        if (file) {
            objectUrl = URL.createObjectURL(file);
            image.src = objectUrl;
        }
    });
    image.addEventListener('load', function () {
        preview.hidden = false;
    });
}());
