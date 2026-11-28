import 'trix';

// Block file attachments in Trix: images are managed through the media fields.
document.addEventListener('trix-file-accept', (e) => e.preventDefault());
