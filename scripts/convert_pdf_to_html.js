const fs = require('fs/promises');
const path = require('path');
const puppeteer = require('puppeteer');
const { pathToFileURL } = require('url');

async function ensureFileExists(filePath) {
  try {
    await fs.access(filePath);
  } catch (error) {
    throw new Error(`File tidak ditemukan: ${filePath}`);
  }
}

async function convertPdfToHtml(inputPdfPath, outputHtmlPath, options = {}) {
  const { embedBackground = true, lineSensitivity = 6 } = options;
  const projectRoot = path.resolve(__dirname, '..');
  const converterPage = path.join(projectRoot, 'public', 'tools', 'pdf-to-html', 'index.html');
  const converterUrl = pathToFileURL(converterPage).toString();

  console.log('Membuka converter:', converterUrl);
  const browser = await puppeteer.launch({ headless: 'new', args: ['--font-render-hinting=medium'] });
  try {
    const page = await browser.newPage();
    page.on('console', async (msg) => {
      const type = msg.type();
      try {
        const args = await Promise.all(msg.args().map(async (arg) => {
          try {
            return await arg.jsonValue();
          } catch {
            return arg.toString();
          }
        }));
        console.log(`[console:${type}]`, ...args);
      } catch (error) {
        console.log(`[console:${type}]`, msg.text());
      }
    });
    page.on('pageerror', (error) => {
      console.error('[pageerror]', error);
    });
    await page.goto(converterUrl, { waitUntil: 'networkidle0', timeout: 60000 });
    console.log('Halaman converter dimuat.');

    await page.waitForFunction(() => typeof pdfjsLib !== 'undefined', { timeout: 30000 });
    console.log('PDF.js terdeteksi.');

    const fileInputHandle = await page.$('#fileInput');
    if (!fileInputHandle) {
      throw new Error('Elemen input file tidak ditemukan pada halaman converter.');
    }

    await fileInputHandle.uploadFile(inputPdfPath);
    console.log('File PDF diunggah:', inputPdfPath);

    await page.evaluate((value) => {
      const lineInput = document.getElementById('lineSensitivity');
      if (lineInput) {
        lineInput.value = value.toString();
      }
    }, lineSensitivity);
    console.log('Sensitivitas baris disetel:', lineSensitivity);

    await page.evaluate((checked) => {
      const checkbox = document.getElementById('embedBackground');
      if (checkbox) {
        checkbox.checked = Boolean(checked);
      }
    }, embedBackground);
    console.log('Pengaturan latar halaman:', embedBackground ? 'aktif' : 'nonaktif');

    await page.click('#convertBtn');
    console.log('Tombol konversi diklik, menunggu hasil...');

    await page.waitForFunction(() => {
      const convertBtn = document.getElementById('convertBtn');
      const downloadBtn = document.getElementById('downloadBtn');
      const loader = document.getElementById('loader');
      if (!convertBtn || !downloadBtn || !loader) return false;
      const loaderActive = loader.classList.contains('active');
      return !downloadBtn.disabled && !loaderActive;
    }, { timeout: 120000 });
    console.log('Konversi selesai menurut UI.');

    const htmlContent = await page.evaluate(() => {
      return typeof htmlResult !== 'undefined' ? htmlResult : '';
    });
    console.log('Konten HTML terambil, panjang karakter:', htmlContent.length);

    if (!htmlContent || !htmlContent.trim()) {
      throw new Error('Converter tidak menghasilkan HTML.');
    }

    await fs.mkdir(path.dirname(outputHtmlPath), { recursive: true });
    await fs.writeFile(outputHtmlPath, htmlContent, 'utf8');
    console.log('File HTML tersimpan:', outputHtmlPath);
  } finally {
    await browser.close();
  }
}

(async () => {
  const [, , inputArg, outputArg, ...flags] = process.argv;
  if (!inputArg || !outputArg) {
    console.error('Penggunaan: node scripts/convert_pdf_to_html.js <input.pdf> <output.html> [--no-background] [--line-sensitivity=angka]');
    process.exit(1);
  }

  const inputPdfPath = path.resolve(process.cwd(), inputArg);
  const outputHtmlPath = path.resolve(process.cwd(), outputArg);

  try {
    await ensureFileExists(inputPdfPath);
  } catch (error) {
    console.error(error.message);
    process.exit(1);
  }

  let embedBackground = true;
  let lineSensitivity = 6;

  flags.forEach((flag) => {
    if (flag === '--no-background') {
      embedBackground = false;
    }
    if (flag.startsWith('--line-sensitivity=')) {
      const value = parseFloat(flag.split('=')[1]);
      if (!Number.isNaN(value) && value > 0) {
        lineSensitivity = value;
      }
    }
  });

  try {
    await convertPdfToHtml(inputPdfPath, outputHtmlPath, { embedBackground, lineSensitivity });
    console.log(`Berhasil mengonversi ${inputPdfPath} → ${outputHtmlPath}`);
  } catch (error) {
    console.error('Gagal mengonversi PDF:', error.message);
    process.exit(1);
  }
})();
