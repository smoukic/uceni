'use strict';

const photoForm = document.querySelector('#profile-photo-form');
const photoInput = photoForm.elements.photo;
const photoStatus = document.querySelector('#profile-photo-status');
const photoButton = photoForm.querySelector('button');

photoForm.addEventListener('submit', async (event) => {
    if (photoForm.dataset.prepared || !window.createImageBitmap || !window.DataTransfer) return;
    event.preventDefault();
    photoButton.disabled = true;
    photoStatus.textContent = 'Připravuji fotku…';

    try {
        const file = photoInput.files[0];
        if (!file || file.size > 25 * 1024 * 1024) throw new Error('size');
        const image = await createImageBitmap(file);
        const size = Math.min(image.width, image.height);
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 320;
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, 320, 320);
        context.drawImage(image, (image.width - size) / 2, (image.height - size) / 2, size, size, 0, 0, 320, 320);
        image.close();
        const jpeg = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));
        if (!jpeg) throw new Error('encode');
        const prepared = new DataTransfer();
        prepared.items.add(new File([jpeg], 'foto.jpg', { type: 'image/jpeg' }));
        photoInput.files = prepared.files;
        photoForm.dataset.prepared = '1';
        photoForm.requestSubmit();
    } catch {
        photoStatus.textContent = 'Fotku se nepodařilo připravit. Zkus obrázek JPEG, PNG nebo WebP do 25 MB.';
        photoButton.disabled = false;
    }
});
