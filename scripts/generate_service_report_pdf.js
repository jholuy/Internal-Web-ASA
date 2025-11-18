const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer');

const projectRoot = path.resolve(__dirname, '..');
const htmlPath = path.resolve(projectRoot, 'src', 'report', 'Service Report.pdf.html');
const fileUrl = `file:///${htmlPath.replace(/\\/g, '/')}`;

const outputDir = path.resolve(projectRoot, 'tmp');
if (!fs.existsSync(outputDir)) {
  fs.mkdirSync(outputDir, { recursive: true });
}
const pdfOutput = path.join(outputDir, 'service-report-preview.pdf');
const screenshotOutput = path.join(outputDir, 'service-report-preview.png');
const logFile = path.join(outputDir, 'generate_pdf.log');
const log = (message) => {
  const timestamp = new Date().toISOString();
  const line = `[${timestamp}] ${message}`;
  console.log(line);
  fs.appendFileSync(logFile, line + '\n');
};

(async () => {
  try {
    log('Launching Puppeteer...');

    log('Launching Puppeteer...');

    const browser = await puppeteer.launch({ headless: 'new' });
    log('Browser launched');
    const page = await browser.newPage();
    log(`Opening ${fileUrl}`);
    await page.goto(fileUrl, { waitUntil: 'networkidle0' });
    log('Page loaded');
    await page.setViewport({ width: 820, height: 1700 });

    // Ensure default inputs contain visible sample values before capture
    const initialMetrics = await page.evaluate(() => {
      const report = document.getElementById('serviceReport');
      const canvas = document.getElementById('signatureCanvasCustomer');
      const wrapper = document.getElementById('reportWrapper');
      return {
        wrapperTop: report?.getBoundingClientRect()?.top ?? null,
        customerCanvasTop: canvas?.getBoundingClientRect()?.top ?? null,
        customerCanvasStyleTop: canvas ? window.getComputedStyle(canvas).top : null,
        canvasOffsetTop: canvas?.offsetTop ?? null,
        wrapperTransform: wrapper ? window.getComputedStyle(wrapper).transform : null
      };
    });
    log(`Initial positions - wrapperTop: ${initialMetrics.wrapperTop}, canvasTop: ${initialMetrics.customerCanvasTop}, canvasStyleTop: ${initialMetrics.customerCanvasStyleTop}, canvasOffsetTop: ${initialMetrics.canvasOffsetTop}, wrapperTransform: ${initialMetrics.wrapperTransform}`);

    await page.evaluate(() => {
      document.getElementById('customerName').value ||= 'PT Contoh Pelanggan';
      document.getElementById('customerAddress').value ||= 'Jl. Contoh No. 123, Batam';
      document.getElementById('picName').value ||= 'Bapak Andi';
      document.getElementById('phoneNumber').value ||= '+62 812 3456 7890';
      document.getElementById('arrivalTime').value ||= '09:00';
      document.getElementById('completionTime').value ||= '15:30';
      document.getElementById('technicianName').value ||= 'Technician Team A';
      document.getElementById('unitDescription').value ||= 'AC Split 2PK - Service rutin';
      document.getElementById('problemIssue').value ||= 'Keluhan AC kurang dingin, indikasi filter kotor.';
      document.getElementById('actionTaken').value ||= 'Pembersihan filter dan evaporator, pengecekan tekanan freon.';
      document.getElementById('notes').value ||= 'Unit kembali normal. Disarankan service berkala tiap 3 bulan.';
      document.getElementById('reportNumber').value ||= 'ASA-001-01';
      document.getElementById('Document').value ||= 'DOC-2025-10-03';
      const checkBox = document.getElementById('checkbox2');
      checkBox && checkBox.classList.add('checked');

      // Make sure sparepart table has a couple of sample entries
      const tbody = document.getElementById('sparepart-table-body');
      if (tbody && tbody.children.length === 0) {
        window.addSparepartRow('1', 'Filter AC', '2', 'Pengganti filter utama');
        window.addSparepartRow('2', 'Freon R32', '1', 'Top up tekanan');
        window.addSparepartRow('3', 'Isolasi pipa', '3', 'Perapihan jalur pipa');
      }

    });

    const drawOnCanvas = async (selector) => {
      const element = await page.$(selector);
      if (!element) return;
      const box = await element.boundingBox();
      if (!box) return;
      const startX = box.x + 10;
      const startY = box.y + box.height / 2;
      await page.mouse.move(startX, startY);
      await page.mouse.down();
      await page.mouse.move(startX + box.width * 0.4, startY - 10, { steps: 10 });
      await page.mouse.move(startX + box.width * 0.8, startY + 5, { steps: 10 });
      await page.mouse.up();
    };

    await drawOnCanvas('#signatureCanvasCustomer');
    await drawOnCanvas('#signatureCanvasTechnician');

    const postDrawMetrics = await page.evaluate(() => {
      const report = document.getElementById('serviceReport');
      const canvas = document.getElementById('signatureCanvasCustomer');
      const wrapper = document.getElementById('reportWrapper');
      return {
        wrapperTop: report?.getBoundingClientRect()?.top ?? null,
        customerCanvasTop: canvas?.getBoundingClientRect()?.top ?? null,
        customerCanvasStyleTop: canvas ? window.getComputedStyle(canvas).top : null,
        canvasOffsetTop: canvas?.offsetTop ?? null,
        wrapperTransform: wrapper ? window.getComputedStyle(wrapper).transform : null
      };
    });
    log(`After drawing - wrapperTop: ${postDrawMetrics.wrapperTop}, canvasTop: ${postDrawMetrics.customerCanvasTop}, canvasStyleTop: ${postDrawMetrics.customerCanvasStyleTop}, canvasOffsetTop: ${postDrawMetrics.canvasOffsetTop}, wrapperTransform: ${postDrawMetrics.wrapperTransform}`);

    // Prepare layout similar to PDF output and grab a screenshot for manual inspection
    await page.evaluate(() => {
      if (typeof prepareForPDF === 'function') {
        prepareForPDF();
      }
    });
    log('Page prepared for PDF');
    await new Promise(resolve => setTimeout(resolve, 1000));
    await page.screenshot({ path: screenshotOutput, fullPage: true });
    log(`Screenshot captured at ${screenshotOutput}`);

    // Generate PDF using the page's own html2pdf configuration
    const pdfDataUri = await page.evaluate(async () => {
      try {
        const element = document.getElementById('reportWrapper');
        const opt = {
          margin: 0,
          image: { type: 'jpeg', quality: 0.98 },
          html2canvas: { scale: 2, useCORS: true, allowTaint: true, backgroundColor: '#ffffff', scrollY: 0 },
          pagebreak: { mode: 'avoid-all' },
          jsPDF: { unit: 'mm', format: 'letter', orientation: 'portrait' }
        };
        const pdfUri = await html2pdf().set(opt).from(element).outputPdf('datauristring');
        return pdfUri;
      } finally {
        if (typeof restoreAfterPDF === 'function') {
          restoreAfterPDF();
        }
      }
    });

    if (!pdfDataUri || !pdfDataUri.startsWith('data:application/pdf')) {
      throw new Error('Failed to generate PDF data URI via html2pdf');
    }

    const base64 = pdfDataUri.replace(/^data:application\/pdf;base64,/, '');
    fs.writeFileSync(pdfOutput, Buffer.from(base64, 'base64'));

    await browser.close();

    log(`PDF saved to: ${pdfOutput}`);
    log(`Screenshot saved to: ${screenshotOutput}`);
  } catch (err) {
    console.error('Failed to generate PDF preview:', err);
    process.exitCode = 1;
  }
})();
