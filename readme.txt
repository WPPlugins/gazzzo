=== Gazzzo – Image Optimizer for CF7 ===
Contributors: pluslink
Tags: contact form 7, email attachments, file upload, image compression, heic
Requires at least: 6.5
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Reduce Contact Form 7 email image attachments in the visitor’s browser before upload.

== Description ==
Gazzzo is a specialized tool for Contact Form 7 file attachments, not a Media Library optimizer. It reduces the upload and email attachment size before the original photo reaches the server, without asking visitors to resize photos manually. It does not optimize existing Media Library images or website assets. It is intended for workflows such as support requests and photo reports.

Gazzzo reduces the size of JPEG and PNG attachments locally in the visitor's browser before submission. It adjusts quality and dimensions to fit the configured budget. No external optimization service is used. Original files are unchanged.

Default settings: 5 images, 6 MB combined, 2 MB per image, 50 MB per original image. Actual limits also depend on Contact Form 7 and server settings. GIF and WebP are passed through only when within budget. HEVC photos in HEIC/HEIF are converted locally to JPEG. See THIRD-PARTY.txt for source and licenses. PNG may be converted to JPEG with a white background if JPEG is permitted by the form. Image quality, dimensions and metadata may change. For original-quality files, use another transfer method.

Advanced settings can be changed by administrators. Device, browser and mail server limitations may prevent successful delivery. Gazzzo does not replace Contact Form 7 server-side validation.

== Source code and build tools ==
The editable Gazzzo PHP, JavaScript and CSS source is included directly in this plugin; no build step is required for those files. The bundled third-party WebAssembly decoder is distributed locally.

* libheif-js 1.23.7: https://github.com/catdad-experiments/libheif-js
* Published package: https://www.npmjs.com/package/libheif-js/v/1.23.7
* Package archive: https://registry.npmjs.org/libheif-js/-/libheif-js-1.23.7.tgz
* Wrapper build tooling: https://github.com/catdad-experiments/libheif-js/blob/master/scripts/install.js
* Upstream Emscripten build project: https://github.com/catdad-experiments/libheif-emscripten
* libheif source: https://github.com/strukturag/libheif/tree/v1.23.7
* libheif build script: https://github.com/strukturag/libheif/blob/v1.23.7/build-emscripten.sh
* libde265 source: https://github.com/strukturag/libde265/tree/v1.0.15

See THIRD-PARTY.txt for attribution, build and replacement information, and the bundled LICENSE files for license terms. The links are for developers only; no external decoder is downloaded at runtime.

== Installation ==
1. Install and activate Contact Form 7.
2. Install and activate Gazzzo.
3. Configure file fields and mail attachments in Contact Form 7.
4. Open Settings > Gazzzo to review the current settings. Test your form before public use.

== Frequently Asked Questions ==
= Are images sent to an external optimization service? =
No. Optimization takes place in the browser. The resulting attachments are submitted through Contact Form 7.

= Does Gazzzo support HEIC or HEIF? =
Allow JPG in the CF7 field. A same-origin worker and WebAssembly are required. Unsupported photos are blocked.

== Changelog ==
= 1.0.4 =
* Clarify the Contact Form 7 attachment workflow and document third-party source and build locations for directory review.

= 1.0.3 =
* Place image optimization feedback immediately after the relevant attachment field.

= 1.0.2 =
* Add local HEIC conversion, a quick guide and optional Hakooo grouping.

= 1.0.1 =
* Document read-only admin tab navigation and tested WordPress version.

= 1.0.0 =
* Initial release candidate.
