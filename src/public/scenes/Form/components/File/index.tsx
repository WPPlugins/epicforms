// The public File Upload field (Uppy, to core's upload route). Bundled with
// the form renderer: the public build is a single ES module, and a split
// chunk would add a second request (and a hashed file) for every form.
export { default } from './UploadField'
