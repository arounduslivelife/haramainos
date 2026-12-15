import Alpine from 'alpinejs';
import Tesseract from 'tesseract.js';

window.Alpine = Alpine;

/**
 * Format angka ke format ribuan Indonesia (contoh: 25000000 -> 25.000.000)
 */
window.formatRupiahInput = function (value) {
    const digits = String(value ?? '').replace(/\D/g, '');
    if (!digits) return '';
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
};

/**
 * Kompresi gambar otomatis di browser sebelum upload (hemat kuota & storage VPS)
 */
window.compressImage = function (file, maxWidth = 1280, quality = 0.78) {
    return new Promise((resolve, reject) => {
        if (!file || !file.type.startsWith('image/')) {
            return resolve(file);
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                let { width, height } = img;
                if (width > maxWidth) {
                    height = Math.round((height * maxWidth) / width);
                    width = maxWidth;
                }
                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(img, 0, 0, width, height);
                canvas.toBlob(
                    (blob) => {
                        if (!blob) return resolve(file);
                        const compressed = new File([blob], file.name.replace(/\.\w+$/, '.jpg'), {
                            type: 'image/jpeg',
                            lastModified: Date.now(),
                        });
                        resolve(compressed);
                    },
                    'image/jpeg',
                    quality
                );
            };
            img.onerror = reject;
            img.src = e.target.result;
        };
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
};

/**
 * Pra-pemrosesan gambar (grayscale + kontras tinggi) khusus untuk meningkatkan akurasi OCR
 */
window.preprocessOcrImage = function (file) {
    return new Promise((resolve) => {
        if (!file || !file.type.startsWith('image/')) return resolve(file);
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                const targetW = Math.min(1800, Math.max(1200, img.width));
                const targetH = Math.round((img.height * targetW) / img.width);
                const canvas = document.createElement('canvas');
                canvas.width = targetW;
                canvas.height = targetH;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, targetW, targetH);
                ctx.drawImage(img, 0, 0, targetW, targetH);

                const imgData = ctx.getImageData(0, 0, targetW, targetH);
                const d = imgData.data;
                for (let i = 0; i < d.length; i += 4) {
                    // Pakai channel merah (lebih tahan terhadap background biru e-KTP) + grayscale
                    const gray = 0.55 * d[i] + 0.35 * d[i + 1] + 0.10 * d[i + 2];
                    const contrasted = Math.min(255, Math.max(0, (gray - 120) * 1.35 + 128));
                    d[i] = d[i + 1] = d[i + 2] = contrasted;
                }
                ctx.putImageData(imgData, 0, 0);
                canvas.toBlob((blob) => resolve(blob || file), 'image/jpeg', 0.92);
            };
            img.onerror = () => resolve(file);
            img.src = e.target.result;
        };
        reader.onerror = () => resolve(file);
        reader.readAsDataURL(file);
    });
};

/**
 * Panggil endpoint OCR AI Gemini di server jika diaktifkan di Pengaturan.
 * Return parsed object jika sukses, atau null untuk fallback ke OCR lokal.
 */
window.tryAiOcr = async function (file, docType, onProgress = () => {}) {
    if (!window.aiOcrConfig?.enabled || !window.aiOcrConfig?.url) {
        return null;
    }
    try {
        onProgress(35);
        const fd = new FormData();
        fd.append('image', file);
        fd.append('doc_type', docType);

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 22000);
        const res = await fetch(window.aiOcrConfig.url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd,
            signal: controller.signal,
        });
        clearTimeout(timer);
        if (!res.ok) return null;
        const data = await res.json();
        onProgress(95);
        if (data && !data.use_local && data.parsed) {
            onProgress(100);
            return data.parsed;
        }
        return null;
    } catch (e) {
        return null;
    }
};

/**
 * OCR KTP lokal di browser menggunakan Tesseract.js + parser KTP Indonesia
 */
window.scanKtpImage = async function (file, onProgress = () => {}) {
    const aiParsed = await window.tryAiOcr(file, 'ktp', onProgress);
    if (aiParsed) {
        return {
            raw: '',
            nik: String(aiParsed.nik || '').replace(/\D/g, '').slice(0, 16),
            full_name: aiParsed.full_name || '',
            birth_place: aiParsed.birth_place || '',
            birth_date: aiParsed.birth_date || '',
            gender: (aiParsed.gender === 'P' || aiParsed.gender === 'L') ? aiParsed.gender : '',
            address: aiParsed.address || '',
        };
    }

    const ocrInput = await window.preprocessOcrImage(file);
    const result = await Tesseract.recognize(ocrInput, 'ind', {
        logger: (m) => {
            if (m.status === 'recognizing text' && typeof m.progress === 'number') {
                onProgress(Math.round(m.progress * 100));
            }
        },
    });

    const rawText = result?.data?.text || '';
    const lines = rawText.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);

    const parsed = {
        raw: rawText,
        nik: '',
        full_name: '',
        birth_place: '',
        birth_date: '',
        gender: '',
        address: '',
    };

    const normalizeDigits = (str) => str
        .replace(/[OoQqD]/g, '0')
        .replace(/[Il|!]/g, '1')
        .replace(/[Zz]/g, '2')
        .replace(/[Ss]/g, '5')
        .replace(/[Gg]/g, '6')
        .replace(/[Bb]/g, '8');

    // 1. Cari NIK (16 digit) — toleran terhadap spasi/strip/tanda baca di e-KTP
    for (let i = 0; i < lines.length; i++) {
        if (/NIK/i.test(lines[i])) {
            const combined = lines[i].replace(/^.*NIK/i, '') + ' ' + (lines[i + 1] || '');
            const cleaned = normalizeDigits(combined).replace(/[^0-9]/g, '');
            const m = cleaned.match(/(\d{16})/);
            if (m) {
                parsed.nik = m[1];
                break;
            }
        }
    }
    if (!parsed.nik) {
        for (const line of lines) {
            const compact = normalizeDigits(line).replace(/[\s\-.:]+/g, '');
            const m = compact.match(/(\d{16})/);
            if (m) {
                parsed.nik = m[1];
                break;
            }
        }
    }

    // 2. Parse baris per baris (toleran terhadap salah baca label OCR)
    const cleanVal = (s) => s.replace(/^[\s:;.\-=]+/, '').replace(/\s+/g, ' ').trim();
    const addrParts = [];

    for (let i = 0; i < lines.length; i++) {
        const line = lines[i];
        const upper = line.toUpperCase();

        if (!parsed.full_name && /(NAMA|NARNA)/i.test(upper)) {
            const val = cleanVal(line.replace(/^.*?(NAMA|NARNA)\s*[:;.\-]?\s*/i, ''));
            if (val.length >= 2) parsed.full_name = val.replace(/[^A-Za-z\s'.,-]/g, '').trim();
        }

        if (!parsed.birth_date && /(TEMPAT|LAHIR|TGL\s*L)/i.test(upper)) {
            const rawVal = cleanVal(line.replace(/^.*?(LAHIR|LHR)\s*[:;.\-]?\s*/i, ''));
            const dateFixed = normalizeDigits(rawVal).match(/(\d{2})[-/\s.](\d{2})[-/\s.](\d{4})/);
            if (dateFixed) {
                const dd = dateFixed[1];
                const mm = dateFixed[2];
                const yyyy = dateFixed[3];
                if (Number(mm) >= 1 && Number(mm) <= 12 && Number(dd) >= 1 && Number(dd) <= 31) {
                    parsed.birth_date = `${yyyy}-${mm}-${dd}`;
                }
                parsed.birth_place = cleanVal(rawVal.slice(0, dateFixed.index)).replace(/[^A-Za-z\s.-]/g, '').trim();
            }
        }

        if (!parsed.gender && /(LAKI|LAK1|PEREMPUAN|PEREMPUAM|WANITA)/i.test(upper)) {
            parsed.gender = /(PEREMPUAN|PEREMPUAM|WANITA)/i.test(upper) ? 'P' : 'L';
        }

        if (/^(ALAMAT|ALMT)/i.test(upper) || upper.includes('ALAMAT')) {
            const val = cleanVal(line.replace(/^.*?(ALAMAT|ALMT)\s*[:;.\-]?\s*/i, ''));
            if (val) addrParts.push(val);
        } else if (addrParts.length > 0 && addrParts.length < 4 && /(RT\s*\/?\s*RW|KEL\s*\/?\s*DESA|KECAMATAN)/i.test(upper)) {
            const val = cleanVal(line.replace(/^.*?(RT\s*\/?\s*RW|KEL\s*\/?\s*DESA|KECAMATAN)\s*[:;.\-]?\s*/i, ''));
            if (val) addrParts.push(val);
        }
    }

    if (addrParts.length > 0) {
        parsed.address = addrParts.join(', ');
    }

    // 3. Validasi silang Gender & Tanggal Lahir dari struktur NIK 16 digit (jika belum terbaca/kurang valid)
    if (parsed.nik && parsed.nik.length === 16) {
        let dd = parseInt(parsed.nik.slice(6, 8), 10);
        const mm = parseInt(parsed.nik.slice(8, 10), 10);
        const yy = parseInt(parsed.nik.slice(10, 12), 10);
        const nikGender = dd > 40 ? 'P' : 'L';
        if (dd > 40) dd -= 40;

        if (!parsed.gender) {
            parsed.gender = nikGender;
        }
        if (!parsed.birth_date && dd >= 1 && dd <= 31 && mm >= 1 && mm <= 12) {
            const curYy = new Date().getFullYear() % 100;
            const fullYear = yy <= curYy ? (2000 + yy) : (1900 + yy);
            parsed.birth_date = `${fullYear}-${String(mm).padStart(2, '0')}-${String(dd).padStart(2, '0')}`;
        }
    }

    return parsed;
};

/**
 * OCR Paspor lokal di browser menggunakan Tesseract.js (MRZ + teks halaman bio paspor Indonesia)
 */
window.scanPassportImage = async function (file, onProgress = () => {}) {
    const aiParsed = await window.tryAiOcr(file, 'passport', onProgress);
    if (aiParsed) {
        return {
            raw: '',
            passport_number: String(aiParsed.passport_number || '').toUpperCase().replace(/\s+/g, ''),
            passport_name: String(aiParsed.passport_name || '').toUpperCase(),
            issuing_office: aiParsed.issuing_office || '',
            issue_date: aiParsed.issue_date || '',
            expiry_date: aiParsed.expiry_date || '',
        };
    }

    const result = await Tesseract.recognize(file, 'eng', {
        logger: (m) => {
            if (m.status === 'recognizing text' && typeof m.progress === 'number') {
                onProgress(Math.round(m.progress * 100));
            }
        },
    });

    const rawText = result?.data?.text || '';
    const lines = rawText.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);

    const parsed = {
        raw: rawText,
        passport_number: '',
        issuing_office: '',
        issue_date: '',
        expiry_date: '',
    };

    const fixDigits = (s) => s.replace(/[OoQqD]/g, '0').replace(/[Il|!]/g, '1').replace(/[Ss]/g, '5').replace(/[Bb]/g, '8');

    // 1. Cek MRZ baris ke-2 (format ICAO TD3: <PASPOR><CHK>IDN<YYMMDD><CHK><M/F><YYMMDD>)
    const compactText = rawText.toUpperCase().replace(/\s+/g, '');
    const mrzMatch = compactText.match(/([A-Z0-9<]{7,9})[0-9A-Z<]?IDN([0-9OILSB]{6})[0-9A-Z<]?[MF<]([0-9OILSB]{6})/);
    if (mrzMatch) {
        parsed.passport_number = mrzMatch[1].replace(/</g, '').trim();
        const expDigits = fixDigits(mrzMatch[3]);
        const yy = parseInt(expDigits.slice(0, 2), 10);
        const mm = expDigits.slice(2, 4);
        const dd = expDigits.slice(4, 6);
        if (Number(mm) >= 1 && Number(mm) <= 12 && Number(dd) >= 1 && Number(dd) <= 31) {
            parsed.expiry_date = `${2000 + yy}-${mm}-${dd}`;
        }
    }

    // 2. Fallback nomor paspor Indonesia (1-2 huruf + 6-7 digit, misal C1234567 / E1234567 / X1234567)
    if (!parsed.passport_number) {
        const noMatch = rawText.toUpperCase().match(/\b([A-Z]{1,2}\s?\d{6,7})\b/);
        if (noMatch) {
            parsed.passport_number = noMatch[1].replace(/\s+/g, '');
        }
    }

    // 3. Parse semua tanggal (DD MMM YYYY atau DD/MM/YYYY) untuk Tgl Terbit & Berlaku Sampai
    const monthMap = {
        JAN: '01', FEB: '02', MAR: '03', APR: '04', MAY: '05', MEI: '05',
        JUN: '06', JUL: '07', AUG: '08', AGU: '08', SEP: '09',
        OCT: '10', OKT: '10', NOV: '11', DEC: '12', DES: '12',
    };
    const foundDates = [];
    const upperText = rawText.toUpperCase();

    for (const m of upperText.matchAll(/\b(\d{2})\s+([A-Z]{3})[A-Z]*\s+(\d{4})\b/g)) {
        const mm = monthMap[m[2]];
        if (mm) foundDates.push(`${m[3]}-${mm}-${m[1]}`);
    }
    for (const m of upperText.matchAll(/\b(\d{2})[-/.](\d{2})[-/.](\d{4})\b/g)) {
        if (Number(m[2]) >= 1 && Number(m[2]) <= 12 && Number(m[1]) >= 1 && Number(m[1]) <= 31) {
            foundDates.push(`${m[3]}-${m[2]}-${m[1]}`);
        }
    }

    const recentDates = [...new Set(foundDates)].filter((d) => Number(d.slice(0, 4)) >= 2015).sort();
    if (!parsed.expiry_date && recentDates.length >= 1) {
        parsed.expiry_date = recentDates[recentDates.length - 1];
    }
    if (!parsed.issue_date && recentDates.length >= 2) {
        const candidates = recentDates.filter((d) => d < (parsed.expiry_date || '9999-12-31'));
        if (candidates.length) {
            parsed.issue_date = candidates[candidates.length - 1];
        }
    }

    // 4. Cari Kantor Imigrasi penerbit
    for (let i = 0; i < lines.length; i++) {
        const upper = lines[i].toUpperCase();
        if (!parsed.issuing_office && (upper.includes('ISSUING') || upper.includes('KANTOR') || upper.includes('IMIGRASI'))) {
            let val = lines[i].replace(/^.*(ISSUING\s*OFFICE|KANTOR\s*YANG\s*MENGELUARKAN|KANTOR\s*IMIGRASI)\s*[:;.-]?\s*/i, '').trim();
            if (!val && lines[i + 1]) {
                val = lines[i + 1].trim();
            }
            if (val && !val.includes('<<') && val.length <= 60) {
                parsed.issuing_office = val;
            }
        }
    }

    return parsed;
};

// Auto-bind input dengan atribut data-rupiah & proteksi global anti double-submit
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[data-rupiah]').forEach((input) => {
        input.setAttribute('inputmode', 'numeric');
        if (input.value) {
            input.value = window.formatRupiahInput(input.value);
        }
        input.addEventListener('input', (e) => {
            e.target.value = window.formatRupiahInput(e.target.value);
        });
    });

    // Global Anti-Double-Submit untuk semua form POST/PUT/PATCH/DELETE
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' || e.defaultPrevented) return;

        if (form.dataset.submitting === '1') {
            e.preventDefault();
            return;
        }

        form.dataset.submitting = '1';
        form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((btn) => {
            btn.disabled = true;
            btn.classList.add('opacity-60', 'cursor-not-allowed', 'pointer-events-none');
            if (btn instanceof HTMLButtonElement && btn.textContent.trim().length > 2 && !btn.querySelector('svg')) {
                btn.dataset.origText = btn.textContent;
                btn.textContent = 'Menyimpan...';
            }
        });
    });
});

// Reset state jika user menekan tombol Back browser
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting="1"]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('button[disabled], input[type="submit"][disabled]').forEach((btn) => {
            btn.disabled = false;
            btn.classList.remove('opacity-60', 'cursor-not-allowed', 'pointer-events-none');
            if (btn.dataset.origText) {
                btn.textContent = btn.dataset.origText;
                delete btn.dataset.origText;
            }
        });
    });
});

Alpine.start();
