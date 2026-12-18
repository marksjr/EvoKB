import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const nm = path.join(root, 'node_modules');
const out = path.join(root, 'assets', 'vendor');

function copyFile(srcRel, destRel) {
  const src = path.join(nm, srcRel);
  const dest = path.join(out, destRel);
  if (!fs.existsSync(src)) {
    throw new Error(`Missing vendor source: ${src}`);
  }
  fs.mkdirSync(path.dirname(dest), { recursive: true });
  fs.copyFileSync(src, dest);
}

function copyDir(srcRel, destRel) {
  const src = path.join(nm, srcRel);
  const dest = path.join(out, destRel);
  if (!fs.existsSync(src)) {
    throw new Error(`Missing vendor dir: ${src}`);
  }
  fs.mkdirSync(dest, { recursive: true });
  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    const s = path.join(src, entry.name);
    const d = path.join(dest, entry.name);
    if (entry.isDirectory()) {
      copyDir(path.join(srcRel, entry.name), path.join(destRel, entry.name));
    } else {
      fs.copyFileSync(s, d);
    }
  }
}

// Lucide UMD
copyFile('lucide/dist/umd/lucide.min.js', 'lucide/lucide.min.js');

// Font Awesome CSS + Webfonts
copyFile('@fortawesome/fontawesome-free/css/all.min.css', 'fontawesome/css/all.min.css');
copyDir('@fortawesome/fontawesome-free/webfonts', 'fontawesome/webfonts');

// jQuery
copyFile('jquery/dist/jquery.min.js', 'jquery/jquery.min.js');

// Summernote Lite CSS + JS + Fonts
copyFile('summernote/dist/summernote-lite.min.css', 'summernote/summernote-lite.min.css');
copyFile('summernote/dist/summernote-lite.min.js', 'summernote/summernote-lite.min.js');
if (fs.existsSync(path.join(nm, 'summernote/dist/font'))) {
  copyDir('summernote/dist/font', 'summernote/font');
}

// Chart.js UMD
copyFile('chart.js/dist/chart.umd.js', 'chartjs/chart.umd.min.js');

// SortableJS
copyFile('sortablejs/Sortable.min.js', 'sortablejs/Sortable.min.js');

// CropperJS
copyFile('cropperjs/dist/cropper.min.css', 'cropperjs/cropper.min.css');
copyFile('cropperjs/dist/cropper.min.js', 'cropperjs/cropper.min.js');

console.log('Local vendor assets copied to assets/vendor/');
