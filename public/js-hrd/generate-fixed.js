// Global variables
let qrHistoryById = {};

// Pagination riwayat QR: 3 data per halaman (client-side, hanya tampilan)
let qrHistoryFullItems = [];
let qrHistoryPage = 1;
const QR_HISTORY_PAGE_SIZE = 3;

// SVG yang cuma punya atribut width/height (tanpa viewBox) nggak bisa di-scale
// proporsional lewat CSS - hasilnya isinya ke-crop (cuma pojok kiri-atas yang
// kelihatan) alih-alih ngecil rapi. Fungsi ini nambahin viewBox otomatis kalau
// belum ada, diambil dari width/height asli SVG-nya.
function ensureSvgViewBox(svgElement) {
    if (!svgElement) return;

    if (!svgElement.getAttribute('viewBox')) {
        const w = parseFloat(svgElement.getAttribute('width')) || svgElement.viewBox?.baseVal?.width || 100;
        const h = parseFloat(svgElement.getAttribute('height')) || svgElement.viewBox?.baseVal?.height || 100;
        svgElement.setAttribute('viewBox', `0 0 ${w} ${h}`);
    }

    svgElement.setAttribute('preserveAspectRatio', 'xMidYMid meet');
    // Atribut width/height lama (kalau ada) bisa bentrok sama style CSS yang
    // mau di-set setelah ini, jadi dibuang - biar cuma viewBox yang ngatur skalanya.
    svgElement.removeAttribute('width');
    svgElement.removeAttribute('height');
}

// Simple generate QR function without errors
function generateQR() {
    console.log('=== GENERATE QR START ===');

    try {
        // Get form values
        const validDate = document.getElementById('validDate').value;
        const startTime = document.getElementById('startTime').value;
        const endTime = document.getElementById('endTime').value;
        const note = document.getElementById('sessionNote').value;
        const latitude = document.getElementById('latitude').value;
        const longitude = document.getElementById('longitude').value;
        const radiusMeter = document.getElementById('radiusMeter').value;

        console.log('Form values:', {
            validDate, startTime, endTime, note, latitude, longitude, radiusMeter
        });

        // Validation
        if (!validDate || !startTime || !endTime || !latitude || !longitude || !radiusMeter) {
            alert('Semua field harus diisi: tanggal, jam, lokasi (latitude/longitude), dan radius!');
            return;
        }

        // Parse values
        const latValue = parseFloat(latitude.toString().replace(',', '.'));
        const lngValue = parseFloat(longitude.toString().replace(',', '.'));

        // Create data object (QR di sistem ini selalu statis)
        const data = {
            nama: note || 'QR Code ' + new Date().toISOString(),
            tanggal: validDate,
            start_time: startTime,
            end_time: endTime,
            latitude: latValue,
            longitude: lngValue,
            radius_meter: parseInt(radiusMeter)
        };

        console.log('Data to send:', data);

        // Get CSRF token
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!token) {
            console.warn("CSRF token tidak ada");
            return;
        }

        // Make API call
        console.log('Making request to: /admin/generate-qr-code');

        fetch("/admin/generate-qr-code", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': "application/json",
            },
            body: JSON.stringify(data),
        })
        .then(async (res) => {
            console.log('Response status:', res.status);
            console.log('Response ok:', res.ok);

            const responseData = await res.json().catch(() => {
                console.error('Failed to parse JSON response');
                return {};
            });

            console.log('Response data:', responseData);

            if (!res.ok) {
                const msg = responseData.message || `HTTP ${res.status}`;
                console.error("Generate QR gagal:", res.status, responseData);
                alert("Gagal generate QR: " + msg);
                return;
            }

            // Success - display QR code
            console.log('Response success:', responseData.success);
            console.log('QR image exists:', !!responseData.qr_image);
            console.log('QR image type:', typeof responseData.qr_image);
            console.log('QR image length:', responseData.qr_image ? responseData.qr_image.length : 'N/A');
            console.log('QR image starts with:', responseData.qr_image ? responseData.qr_image.substring(0, 50) : 'N/A');

            if (responseData.success && responseData.qr_image) {
                console.log('Calling displayQRCode...');
                displayQRCode(responseData.qr_image, responseData.qr_data);
                alert("QR Code berhasil di-generate!");
            } else {
                console.error('Invalid response:', responseData);
                alert("Response invalid dari server");
            }

        })
        .catch((err) => {
            console.error("Gagal generate QR", err);
            alert("Gagal generate QR (jaringan/kesalahan tidak diketahui).");
        });

    } catch (error) {
        console.error('Error in generateQR:', error);
        alert('Terjadi error: ' + error.message);
    }
}

// Simple display QR code function
function displayQRCode(qrImage, qrData) {
    console.log('=== DISPLAY QR CODE START ===');
    console.log('QR Image type:', typeof qrImage);
    console.log('QR Image length:', qrImage ? qrImage.length : 'N/A');
    console.log('QR Image starts with:', qrImage ? qrImage.substring(0, 50) : 'N/A');
    console.log('QR Data:', qrData);

    const qrContainer = document.getElementById('qrcode');
    console.log('QR Container found:', !!qrContainer);
    console.log('QR Container current HTML:', qrContainer.innerHTML.substring(0, 100));

    console.log('QR Image type check:', typeof qrImage);
    console.log('QR Image first 100 chars:', qrImage ? qrImage.substring(0, 100) : 'N/A');

    // Better SVG detection
    const isSvg = qrImage && (qrImage.trim().startsWith('<svg') || qrImage.includes('<svg'));

    if (isSvg) {
        console.log('Displaying as SVG...');

        // Clear container and add custom styling
        qrContainer.innerHTML = '';
        qrContainer.style.width = '100%';
        qrContainer.style.height = 'auto';
        qrContainer.style.overflow = 'visible';
        qrContainer.style.display = 'flex';
        qrContainer.style.justifyContent = 'center';
        qrContainer.style.alignItems = 'center';
        qrContainer.style.padding = '20px';

        // Create a wrapper div
        const wrapper = document.createElement('div');
        wrapper.style.width = '400px';
        wrapper.style.height = '400px';
        wrapper.style.maxWidth = '100%';
        wrapper.innerHTML = qrImage;

        qrContainer.appendChild(wrapper);

        // Add styles to SVG
        const svgElement = wrapper.querySelector('svg');
        if (svgElement) {
            ensureSvgViewBox(svgElement);
            svgElement.style.width = '100%';
            svgElement.style.height = '100%';
            svgElement.style.display = 'block';
            console.log('SVG element found and styled');
        } else {
            console.error('SVG element not found in wrapper');
        }
    } else {
        console.log('Displaying as IMG or fallback...');
        qrContainer.innerHTML = `<div style="width: 400px; max-width: 100%; margin: 0 auto; padding: 20px; text-align: center;">
            ${qrImage.startsWith('data:') ?
                `<img src="${qrImage}" alt="QR Code" style="width: 100%; height: auto; display: block;">` :
                `<div style="padding: 20px; background: #f0f0f0; border-radius: 10px;">
                    <p style="color: #666; margin: 0;">QR Code Data:</p>
                    <p style="color: #333; font-size: 12px; word-break: break-all;">${qrImage}</p>
                </div>`
            }
        </div>`;
    }

    console.log('QR Container new HTML:', qrContainer.innerHTML.substring(0, 100));

    const statusEl = document.getElementById('qrStatus');
    const detailEl = document.getElementById('qrDetail');

    console.log('Status element found:', !!statusEl);
    console.log('Detail element found:', !!detailEl);

    if (statusEl) {
        statusEl.innerHTML = '<span style="color: green;">✅ QR Code Generated</span>';
    }

    if (detailEl) {
        detailEl.innerHTML = `<small>QR Code Generated Successfully</small>`;
    }

    console.log('=== DISPLAY QR CODE END ===');
}

function escapeHtml(str) {
    if (!str) return "";
    return str.replace(/[&<>]/g, function (m) {
        if (m === "&") return "&amp;";
        if (m === "<") return "&lt;";
        if (m === ">") return "&gt;";
    });
}

// Function to display QR image in history
function displayHistoryQR(qrImage, containerId) {
    console.log('Displaying history QR:', containerId);
    console.log('QR Image type:', typeof qrImage);
    console.log('QR Image length:', qrImage ? qrImage.length : 'N/A');
    console.log('QR Image starts with:', qrImage ? qrImage.substring(0, 50) : 'N/A');

    const container = document.getElementById(containerId);

    if (!container) {
        console.error('Container not found:', containerId);
        return;
    }

    if (qrImage && (qrImage.trim().startsWith('<svg') || qrImage.trim().startsWith('<?xml'))) {
        console.log('Displaying SVG/XML QR...');
        container.innerHTML = qrImage;
        const svgElement = container.querySelector('svg');
        if (svgElement) {
            ensureSvgViewBox(svgElement);
            svgElement.style.width = '60px';
            svgElement.style.height = '60px';
            svgElement.style.display = 'block';
            svgElement.style.margin = '0 auto';
            console.log('SVG element styled successfully');
        } else {
            console.error('SVG element not found after innerHTML');
            // Fallback: try to find any element and style it
            const firstElement = container.firstElementChild;
            if (firstElement) {
                firstElement.style.width = '60px';
                firstElement.style.height = '60px';
                firstElement.style.display = 'block';
                firstElement.style.margin = '0 auto';
                console.log('First element styled as fallback');
            }
        }
    } else if (qrImage && qrImage.startsWith('data:image')) {
        console.log('Displaying data URL QR...');
        container.innerHTML = `<img src="${qrImage}" alt="QR Code" style="width: 60px; height: 60px; display: block; margin: 0 auto;">`;
    } else {
        console.log('No QR image available, showing placeholder');
        container.innerHTML = '<div style="width: 60px; height: 60px; background: #f0f0f0; border: 1px solid #ddd; display: flex; align-items: center; justify-content: center; font-size: 8px; text-align: center; color: #666; margin: 0 auto;">No QR</div>';
    }

    console.log('Container HTML after update:', container.innerHTML.substring(0, 100));
}

// Function to render QR history with images
function renderQrHistoryWithImages(items, startIndex = 0) {
    const tbody = document.getElementById('historyTableBody');
    if (!tbody) return;

    tbody.innerHTML = '';

    items.forEach((item, index) => {
        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td>${startIndex + index + 1}</td>
            <td><strong>${item.nama || 'QR Code'}</strong></td>
            <td>${item.valid_date}</td>
            <td>${item.start_time} – ${item.end_time}</td>
            <td><div id="history-qr-${item.id_generate}" style="width: 60px; height: 60px;"></div></td>
            <td><span class="badge badge-${item.status}">${item.status}</span></td>
            <td>
                <button type="button" class="btn btn-sm btn-secondary" onclick="applyHistoryItem('${item.id_generate}')">
                    <i class="fas fa-file-import"></i> Muat
                </button>
                <button type="button" class="btn btn-sm btn-danger" onclick="deleteQrHistory('${item.id_generate}')">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);

        // Display QR image if available
        if (item.qr_image) {
            setTimeout(() => {
                displayHistoryQR(item.qr_image, `history-qr-${item.id_generate}`);
            }, 100);
        }
    });
}

// Ambil potongan 3 data sesuai halaman aktif, lalu render tabel + pagination
function renderQrHistoryPage() {
    const totalItems = qrHistoryFullItems.length;
    const totalPages = Math.max(1, Math.ceil(totalItems / QR_HISTORY_PAGE_SIZE));

    if (qrHistoryPage < 1) qrHistoryPage = 1;
    if (qrHistoryPage > totalPages) qrHistoryPage = totalPages;

    const startIdx = (qrHistoryPage - 1) * QR_HISTORY_PAGE_SIZE;
    const pageItems = qrHistoryFullItems.slice(startIdx, startIdx + QR_HISTORY_PAGE_SIZE);

    if (pageItems.length === 0) {
        const tbody = document.getElementById('historyTableBody');
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="7" class="qr-history-table-empty">Belum ada riwayat QR</td></tr>';
        }
    } else {
        renderQrHistoryWithImages(pageItems, startIdx);
    }

    renderQrHistoryPagination(totalItems, totalPages);
}

// Dipanggil saat tombol nomor halaman / prev / next di riwayat QR diklik
function goToQrHistoryPage(page) {
    qrHistoryPage = page;
    renderQrHistoryPage();
}

// Render tombol-tombol pagination riwayat QR
function renderQrHistoryPagination(totalItems, totalPages) {
    const wrapper = document.getElementById('historyPaginationWrapper');
    if (!wrapper) return;

    if (totalItems === 0) {
        wrapper.innerHTML = '';
        return;
    }

    const startItem = (qrHistoryPage - 1) * QR_HISTORY_PAGE_SIZE + 1;
    const endItem = Math.min(qrHistoryPage * QR_HISTORY_PAGE_SIZE, totalItems);

    let html = `<div class="pagination-info">Menampilkan ${startItem}-${endItem} dari ${totalItems} data</div>`;
    html += '<div class="pagination-buttons">';

    html += `<button type="button" class="btn btn-sm btn-secondary" ${qrHistoryPage === 1 ? 'disabled' : ''} onclick="goToQrHistoryPage(${qrHistoryPage - 1})"><i class="fas fa-chevron-left"></i></button>`;

    const maxButtons = 5;
    let startPage = Math.max(1, qrHistoryPage - Math.floor(maxButtons / 2));
    let endPage = Math.min(totalPages, startPage + maxButtons - 1);
    startPage = Math.max(1, endPage - maxButtons + 1);

    if (startPage > 1) {
        html += `<button type="button" class="btn btn-sm btn-secondary" onclick="goToQrHistoryPage(1)">1</button>`;
        if (startPage > 2) html += '<span class="pagination-ellipsis">...</span>';
    }

    for (let p = startPage; p <= endPage; p++) {
        html += `<button type="button" class="btn btn-sm ${p === qrHistoryPage ? 'btn-primary' : 'btn-secondary'}" onclick="goToQrHistoryPage(${p})">${p}</button>`;
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) html += '<span class="pagination-ellipsis">...</span>';
        html += `<button type="button" class="btn btn-sm btn-secondary" onclick="goToQrHistoryPage(${totalPages})">${totalPages}</button>`;
    }

    html += `<button type="button" class="btn btn-sm btn-secondary" ${qrHistoryPage === totalPages ? 'disabled' : ''} onclick="goToQrHistoryPage(${qrHistoryPage + 1})"><i class="fas fa-chevron-right"></i></button>`;

    html += '</div>';
    wrapper.innerHTML = html;
}

// Function to load QR history with images
function loadQrHistoryWithImages() {
    fetch("/admin/qr-history")
        .then((r) => r.json())
        .then((data) => {
            console.log('History data received:', data);
            const items = data.items || [];

            // Update global qrHistoryById
            qrHistoryById = {};
            items.forEach(item => {
                qrHistoryById[String(item.id_generate)] = item;
            });

            // Simpan seluruh data, lalu tampilkan mulai dari halaman 1 (3 data/halaman)
            qrHistoryFullItems = items;
            qrHistoryPage = 1;
            renderQrHistoryPage();

            // Ringkasan status dihitung dari SELURUH data, bukan cuma 1 halaman
            const upcoming = items.filter(item => item.status === 'upcoming').length;
            const active = items.filter(item => item.status === 'active').length;
            const expired = items.filter(item => item.status === 'expired').length;

            document.getElementById('historyCountUpcoming').textContent = upcoming;
            document.getElementById('historyCountActive').textContent = active;
            document.getElementById('historyCountExpired').textContent = expired;
        })
        .catch((err) => {
            console.error("Gagal muat riwayat QR:", err);
            const tbody = document.getElementById('historyTableBody');
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; color: #666;">Gagal memuat riwayat QR</td></tr>';
            }
        });
}

// Auto-load QR history when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, calling loadQrHistoryWithImages');
    setTimeout(() => {
        loadQrHistoryWithImages();
    }, 1000);
});

// Function to apply history item to form (Muat button)
function applyHistoryItem(id) {
    console.log('Applying history item:', id);

    const item = qrHistoryById ? qrHistoryById[id] : null;
    if (!item) {
        console.error('History item not found:', id);
        alert('QR Code tidak ditemukan!');
        return;
    }

    // Display QR code if available - FOCUS ON PREVIEW
    if (item.qr_image) {
        console.log('Displaying QR from history in preview area');
        displayQRCode(item.qr_image, null);

        // Update status untuk preview
        const statusEl = document.getElementById('qrStatus');
        const detailEl = document.getElementById('qrDetail');

        if (statusEl) {
            statusEl.innerHTML = `<span style="color: blue;">✅ QR Code Dimuat dari Riwayat</span>`;
        }

        if (detailEl) {
            detailEl.innerHTML = `<small>${item.nama || 'QR Code'} - ${item.valid_date} ${item.start_time}-${item.end_time}</small>`;
        }

        console.log('QR Code displayed in preview area successfully');
    } else {
        console.log('No QR image available for this item');
        alert('QR Code tidak memiliki gambar!');
        return;
    }

    // Optional: Juga isi form data (tapi tidak fokus)
    document.getElementById('nama').value = item.nama || '';
    document.getElementById('validDate').value = item.valid_date || '';
    document.getElementById('startTime').value = item.start_time || '';
    document.getElementById('endTime').value = item.end_time || '';
    document.getElementById('latitude').value = item.latitude || '';
    document.getElementById('longitude').value = item.longitude || '';
    document.getElementById('radiusMeter').value = item.radius_meter || '';

    console.log('History item loaded to preview successfully');
    alert('QR Code berhasil dimuat ke preview!');
}

// Function to delete QR history (Hapus button)
function deleteQrHistory(id) {
    console.log('Deleting QR history:', id);

    if (!confirm('Apakah Anda yakin ingin menghapus QR Code ini?')) {
        return;
    }

    fetch(`/admin/qr-history/${id}`, {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        }
    })
    .then(response => response.json())
    .then(data => {
        console.log('Delete response:', data);

        if (data.ok || data.success) {
            alert('QR Code berhasil dihapus!');

            // Reload history
            loadQrHistoryWithImages();

            // Clear current QR if it's the one being deleted
            const currentQR = document.getElementById('qrcode');
            if (currentQR && currentQR.innerHTML.includes(id)) {
                clearQR();
            }
        } else {
            alert('Gagal menghapus QR Code!');
        }
    })
    .catch(error => {
        console.error('Delete error:', error);
        alert('Terjadi kesalahan saat menghapus QR Code!');
    });
}

// Function to clear current QR
function clearQR() {
    console.log('Clearing current QR');

    const qrContainer = document.getElementById('qrcode');
    if (qrContainer) {
        qrContainer.innerHTML = '<div style="padding:40px;color:#94a3b8;text-align:center"><i class="fas fa-qrcode" style="font-size:64px;margin-bottom:10px;display:block"></i>Belum ada QR<br>Silakan generate</div>';
    }

    const statusEl = document.getElementById('qrStatus');
    const detailEl = document.getElementById('qrDetail');

    if (statusEl) {
        statusEl.innerHTML = '';
    }

    if (detailEl) {
        detailEl.innerHTML = '';
    }

    // Clear form
    document.getElementById('nama').value = '';
    document.getElementById('validDate').value = '';
    document.getElementById('startTime').value = '';
    document.getElementById('endTime').value = '';
    document.getElementById('latitude').value = '-6.493824578955157';
    document.getElementById('longitude').value = '106.86214638482521';
    document.getElementById('radiusMeter').value = '50';

    console.log('QR cleared successfully');
}

// Function to download QR code
function downloadQR() {
    console.log('Downloading QR code...');

    const qrContainer = document.getElementById('qrcode');
    if (!qrContainer) {
        alert('QR Code tidak ditemukan!');
        return;
    }

    const svgElement = qrContainer.querySelector('svg');
    if (!svgElement) {
        alert('QR Code tidak tersedia untuk di-download!');
        return;
    }

    // Get SVG content
    const svgData = new XMLSerializer().serializeToString(svgElement);
    const svgBlob = new Blob([svgData], {type: 'image/svg+xml;charset=utf-8'});
    const svgUrl = URL.createObjectURL(svgBlob);

    // Create download link
    const downloadLink = document.createElement('a');
    downloadLink.href = svgUrl;
    downloadLink.download = `QR-Code-${new Date().getTime()}.svg`;
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);

    // Clean up
    URL.revokeObjectURL(svgUrl);

    console.log('QR Code downloaded successfully');
    alert('QR Code berhasil di-download!');
}

// Function to print QR code as PDF
function printQR() {
    console.log('Generating QR PDF...');

    const qrContainer = document.getElementById('qrcode');
    if (!qrContainer) {
        alert('QR Code tidak ditemukan!');
        return;
    }

    const svgElement = qrContainer.querySelector('svg');
    if (!svgElement) {
        alert('QR Code tidak tersedia untuk di-print!');
        return;
    }

    // Get QR info from status and detail
    const statusEl = document.getElementById('qrStatus');
    const detailEl = document.getElementById('qrDetail');

    const status = statusEl ? statusEl.textContent : '';
    const detail = detailEl ? detailEl.textContent : '';

    // Initialize jsPDF
    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4'
    });

    // Convert SVG to canvas using html2canvas
    const svgContainer = document.createElement('div');
    svgContainer.style.position = 'absolute';
    svgContainer.style.left = '-9999px';
    svgContainer.innerHTML = svgElement.outerHTML;
    document.body.appendChild(svgContainer);

    html2canvas(svgContainer, {
        scale: 2,
        backgroundColor: '#ffffff'
    }).then(canvas => {
        // Add title
        pdf.setFontSize(20);
        pdf.text('QR Code Absensi', 105, 20, { align: 'center' });

        // Add QR code image
        const imgData = canvas.toDataURL('image/png');
        const imgWidth = 80; // mm
        const imgHeight = (canvas.height * imgWidth) / canvas.width;
        const x = (210 - imgWidth) / 2; // Center on A4 (210mm width)
        const y = 30;

        pdf.addImage(imgData, 'PNG', x, y, imgWidth, imgHeight);

        // Add info text
        pdf.setFontSize(12);
        const infoY = y + imgHeight + 20;

        pdf.text(`Status: ${status}`, 20, infoY);
        pdf.text(`Info: ${detail}`, 20, infoY + 10);
        pdf.text(`Generated: ${new Date().toLocaleString('id-ID')}`, 20, infoY + 20);

        // Add footer
        pdf.setFontSize(10);
        pdf.text('Generated by QR Code Absensi System', 105, 280, { align: 'center' });

        // Save PDF
        const fileName = `QR-Code-${new Date().getTime()}.pdf`;
        pdf.save(fileName);

        // Clean up
        document.body.removeChild(svgContainer);

        console.log('PDF generated successfully');
        alert(`PDF berhasil di-generate: ${fileName}`);
    }).catch(error => {
        console.error('Error generating PDF:', error);
        document.body.removeChild(svgContainer);
        alert('Gagal generate PDF QR Code!');
    });
}

console.log('generate-fixed.js loaded');