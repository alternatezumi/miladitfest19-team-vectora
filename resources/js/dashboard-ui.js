/**
 * PKL Tertata — Branch: fe-dashboard
 * Seluruh skrip interaktif: Login Demo, Pendaftaran (Mandiri & Kolektif), Verifikasi Satpol PP, & Retribusi
 */
document.addEventListener('DOMContentLoaded', function () {
    initLoginPage();
    initPendaftaranTabs();
    initMandiriForm();
    initKolektifForm();
    initVerifikasiDashboard();
    initRetribusiDashboard();
});

/* ==========================================================================
   1. Halaman Login
   ========================================================================== */
function initLoginPage() {
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const submitBtn = document.getElementById('btn-submit-login');
    const toggleBtn = document.getElementById('toggle-password-btn');
    const demoContainer = document.getElementById('demo-account-list');

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', function () {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleBtn.textContent = isHidden ? 'Sembunyikan' : 'Lihat';
            toggleBtn.setAttribute('aria-pressed', String(isHidden));
        });
    }

    if (demoContainer && emailInput && passwordInput) {
        const demoPassword = demoContainer.dataset.demoPassword || '';
        const demoButtons = demoContainer.querySelectorAll('.dash-demo-btn');

        demoButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                emailInput.value = btn.dataset.email || '';
                if (demoPassword) {
                    passwordInput.value = demoPassword;
                }

                demoButtons.forEach(function (item) {
                    item.classList.remove('is-selected');
                });
                btn.classList.add('is-selected');

                if (submitBtn) {
                    submitBtn.focus();
                }
            });
        });
    }
}

/* ==========================================================================
   2. Form Pendaftaran (Tab, Pratinjau 4:3, Peta Leaflet, Kolektif)
   ========================================================================== */
function initPendaftaranTabs() {
    const tabButtons = document.querySelectorAll('[data-dash-tab]');
    const tabPanels = document.querySelectorAll('[data-dash-panel]');
    if (!tabButtons.length || !tabPanels.length) return;

    function activateTab(targetName) {
        tabButtons.forEach((btn) => {
            if (btn.disabled) return;
            const isTarget = btn.dataset.dashTab === targetName;
            btn.classList.toggle('is-active', isTarget);
            btn.setAttribute('aria-selected', String(isTarget));
        });

        tabPanels.forEach((panel) => {
            panel.hidden = panel.dataset.dashPanel !== targetName;
        });

        document.dispatchEvent(new CustomEvent('dash:tab-changed', { detail: { tab: targetName } }));
    }

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', function () {
            if (btn.disabled) return;
            activateTab(btn.dataset.dashTab);
        });
    });
}

function bindPhotoPreview(fileInput, previewImg, placeholderEl, metaEl) {
    if (!fileInput || !previewImg) return;
    let activeObjectUrl = null;

    fileInput.addEventListener('change', function () {
        const file = fileInput.files && fileInput.files[0];
        if (activeObjectUrl) {
            URL.revokeObjectURL(activeObjectUrl);
            activeObjectUrl = null;
        }

        if (!file) {
            previewImg.hidden = true;
            previewImg.removeAttribute('src');
            if (placeholderEl) placeholderEl.hidden = false;
            if (metaEl) metaEl.textContent = 'Format JPG, PNG, atau WEBP, ukuran maksimal 2 MB.';
            return;
        }

        const sizeKb = Math.max(1, Math.round(file.size / 1024));
        if (metaEl) {
            metaEl.textContent = `${file.name} (${sizeKb} KB)`;
        }

        activeObjectUrl = URL.createObjectURL(file);
        previewImg.src = activeObjectUrl;
        previewImg.hidden = false;
        if (placeholderEl) placeholderEl.hidden = true;
    });
}

function updateZoneFeedback(selectEl, startInput, endInput, infoEl, warnEl) {
    if (!selectEl || !infoEl) return;
    const opt = selectEl.options[selectEl.selectedIndex];

    if (!opt || !opt.value) {
        infoEl.textContent = 'Pilih zona untuk melihat jam operasional resmi kawasan.';
        if (warnEl) warnEl.hidden = true;
        return;
    }

    const zStart = opt.dataset.jamMulai || '';
    const zEnd = opt.dataset.jamSelesai || '';
    if (zStart && zEnd) {
        infoEl.textContent = `Jam zona ini: ${zStart} - ${zEnd}.`;
    } else {
        infoEl.textContent = 'Zona ini tidak memiliki batasan jam operasional khusus.';
    }

    if (!warnEl) return;
    const uStart = startInput ? startInput.value : '';
    const uEnd = endInput ? endInput.value : '';
    if (zStart && zEnd && uStart && uEnd && (uStart < zStart || uEnd > zEnd || uStart >= uEnd)) {
        warnEl.hidden = false;
    } else {
        warnEl.hidden = true;
    }
}

function createLeafletPicker(containerId, centerConfig, onPick) {
    const el = document.getElementById(containerId);
    if (!el) return null;

    if (typeof window.L === 'undefined') {
        el.textContent = '';
        const msg = document.createElement('p');
        msg.className = 'dash-photo-placeholder';
        msg.textContent = 'Peta tidak dapat dimuat (Leaflet/OpenStreetMap belum tersedia).';
        el.appendChild(msg);
        return null;
    }

    const lat = Number(centerConfig.lat) || 0.5170;
    const lng = Number(centerConfig.lng) || 101.4470;
    const zoom = Number(centerConfig.zoom) || 14;

    const map = window.L.map(el).setView([lat, lng], zoom);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    let marker = null;

    function setPoint(pLat, pLng, pan) {
        const numLat = Number(pLat);
        const numLng = Number(pLng);
        if (Number.isNaN(numLat) || Number.isNaN(numLng)) return;

        if (!marker) {
            marker = window.L.marker([numLat, numLng]).addTo(map);
        } else {
            marker.setLatLng([numLat, numLng]);
        }
        if (pan) {
            map.panTo([numLat, numLng]);
        }
    }

    map.on('click', function (ev) {
        const pickedLat = ev.latlng.lat.toFixed(7);
        const pickedLng = ev.latlng.lng.toFixed(7);
        setPoint(pickedLat, pickedLng, false);
        if (typeof onPick === 'function') {
            onPick(pickedLat, pickedLng);
        }
    });

    return { map, setPoint };
}

function initMandiriForm() {
    const form = document.getElementById('form-pendaftaran-mandiri');
    if (!form) return;

    const zonaSelect = document.getElementById('zona_id');
    const jamMulai = document.getElementById('jam_mulai');
    const jamSelesai = document.getElementById('jam_selesai');
    const zoneInfo = document.getElementById('mandiri-zone-info');
    const zoneWarn = document.getElementById('mandiri-zone-warning');

    const syncZone = () => updateZoneFeedback(zonaSelect, jamMulai, jamSelesai, zoneInfo, zoneWarn);
    if (zonaSelect) zonaSelect.addEventListener('change', syncZone);
    if (jamMulai) jamMulai.addEventListener('change', syncZone);
    if (jamSelesai) jamSelesai.addEventListener('change', syncZone);
    syncZone();

    bindPhotoPreview(
        document.getElementById('foto'),
        document.getElementById('mandiri-photo-preview'),
        document.getElementById('mandiri-photo-placeholder'),
        document.getElementById('mandiri-photo-meta')
    );

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const coordStatus = document.getElementById('mandiri-coord-status');
    const mapBox = document.getElementById('map-pendaftaran-mandiri');

    if (mapBox) {
        const picker = createLeafletPicker('map-pendaftaran-mandiri', {
            lat: mapBox.dataset.centerLat,
            lng: mapBox.dataset.centerLng,
            zoom: mapBox.dataset.centerZoom,
        }, function (pickedLat, pickedLng) {
            if (latInput) latInput.value = pickedLat;
            if (lngInput) lngInput.value = pickedLng;
            if (coordStatus) {
                coordStatus.textContent = `Titik lokasi ditandai: ${pickedLat}, ${pickedLng}`;
            }
        });

        if (picker && latInput && lngInput && latInput.value && lngInput.value) {
            picker.setPoint(latInput.value, lngInput.value, true);
        }

        document.addEventListener('dash:tab-changed', function (ev) {
            if (ev.detail && ev.detail.tab === 'mandiri' && picker) {
                setTimeout(() => picker.map.invalidateSize(), 50);
            }
        });
    }

    const submitBtn = document.getElementById('btn-submit-mandiri');
    form.addEventListener('submit', function () {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Mengirim...';
        }
    });
}

function initKolektifForm() {
    const form = document.getElementById('form-pendaftaran-kolektif');
    const listEl = document.getElementById('kolektif-rows');
    const tpl = document.getElementById('kolektif-row-template');
    const addBtn = document.getElementById('btn-tambah-lapak');
    const countLabel = document.getElementById('kolektif-count-summary');
    const mapBox = document.getElementById('map-pendaftaran-kolektif');
    if (!form || !listEl || !tpl) return;

    let activeRow = null;
    let kolektifPicker = null;
    let mapInitialized = false;

    function ensureKolektifMap() {
        if (mapInitialized || !mapBox) return;
        mapInitialized = true;
        kolektifPicker = createLeafletPicker('map-pendaftaran-kolektif', {
            lat: mapBox.dataset.centerLat,
            lng: mapBox.dataset.centerLng,
            zoom: mapBox.dataset.centerZoom,
        }, function (pickedLat, pickedLng) {
            if (!activeRow) return;
            const rLat = activeRow.querySelector('[data-field="latitude"]');
            const rLng = activeRow.querySelector('[data-field="longitude"]');
            if (rLat) rLat.value = pickedLat;
            if (rLng) rLng.value = pickedLng;
        });
    }

    function setActiveRow(row) {
        listEl.querySelectorAll('.dash-kolektif-row').forEach((r) => {
            r.classList.remove('is-picking-map');
        });
        activeRow = row;
        if (activeRow) {
            activeRow.classList.add('is-picking-map');
            const rLat = activeRow.querySelector('[data-field="latitude"]');
            const rLng = activeRow.querySelector('[data-field="longitude"]');
            if (kolektifPicker && rLat && rLng && rLat.value && rLng.value) {
                kolektifPicker.setPoint(rLat.value, rLng.value, true);
            }
        }
    }

    function reindexRows() {
        const rows = listEl.querySelectorAll('.dash-kolektif-row');
        rows.forEach((row, idx) => {
            const title = row.querySelector('.dash-kolektif-row__title');
            if (title) title.textContent = `Lapak Anggota #${idx + 1}`;

            row.querySelectorAll('[data-name-pattern]').forEach((input) => {
                input.name = input.dataset.namePattern.replace('__INDEX__', String(idx));
            });

            const removeBtn = row.querySelector('[data-action="remove-row"]');
            if (removeBtn) {
                removeBtn.disabled = rows.length <= 1;
            }
        });

        if (countLabel) {
            countLabel.textContent = `${rows.length} lapak akan diajukan.`;
        }
    }

    function wireRow(row) {
        const modeSelect = row.querySelector('[data-field="mode_pemilik"]');
        const existingBox = row.querySelector('[data-owner-box="existing"]');
        const newBox = row.querySelector('[data-owner-box="new"]');

        function syncOwnerMode() {
            if (!modeSelect || !existingBox || !newBox) return;
            const useNew = modeSelect.value === 'baru';
            existingBox.hidden = useNew;
            newBox.hidden = !useNew;
            existingBox.querySelectorAll('select, input').forEach((el) => { el.disabled = useNew; });
            newBox.querySelectorAll('select, input').forEach((el) => { el.disabled = !useNew; });
        }
        if (modeSelect) {
            modeSelect.addEventListener('change', syncOwnerMode);
            syncOwnerMode();
        }

        const zSel = row.querySelector('[data-field="zona_id"]');
        const jStart = row.querySelector('[data-field="jam_mulai"]');
        const jEnd = row.querySelector('[data-field="jam_selesai"]');
        const zInfo = row.querySelector('[data-role="zone-info"]');
        const zWarn = row.querySelector('[data-role="zone-warning"]');
        const syncRowZone = () => updateZoneFeedback(zSel, jStart, jEnd, zInfo, zWarn);
        if (zSel) zSel.addEventListener('change', syncRowZone);
        if (jStart) jStart.addEventListener('change', syncRowZone);
        if (jEnd) jEnd.addEventListener('change', syncRowZone);
        syncRowZone();

        bindPhotoPreview(
            row.querySelector('[data-field="foto"]'),
            row.querySelector('[data-role="photo-preview"]'),
            row.querySelector('[data-role="photo-placeholder"]'),
            row.querySelector('[data-role="photo-meta"]')
        );

        const pickBtn = row.querySelector('[data-action="pick-map"]');
        if (pickBtn) {
            pickBtn.addEventListener('click', function () {
                ensureKolektifMap();
                setActiveRow(row);
                if (mapBox) {
                    mapBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        }

        const removeBtn = row.querySelector('[data-action="remove-row"]');
        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                const rows = listEl.querySelectorAll('.dash-kolektif-row');
                if (rows.length <= 1) return;
                const wasActive = activeRow === row;
                row.remove();
                reindexRows();
                if (wasActive) {
                    setActiveRow(listEl.querySelector('.dash-kolektif-row'));
                }
            });
        }
    }

    listEl.querySelectorAll('.dash-kolektif-row').forEach((row) => wireRow(row));
    reindexRows();
    if (listEl.firstElementChild) {
        setActiveRow(listEl.firstElementChild);
    }

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            const fragment = tpl.content.cloneNode(true);
            const newRow = fragment.querySelector('.dash-kolektif-row');
            listEl.appendChild(fragment);
            wireRow(newRow);
            reindexRows();
            setActiveRow(newRow);
        });
    }

    document.addEventListener('dash:tab-changed', function (ev) {
        if (ev.detail && ev.detail.tab === 'kolektif') {
            ensureKolektifMap();
            if (kolektifPicker) {
                setTimeout(() => kolektifPicker.map.invalidateSize(), 50);
            }
        }
    });

    const submitBtn = document.getElementById('btn-submit-kolektif');
    form.addEventListener('submit', function () {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Mengirim...';
        }
    });
}

/* ==========================================================================
   3. Dasbor Verifikasi Satpol PP (Master-Detail + Mini-Map + Catatan Wajib)
   ========================================================================== */
function initVerifikasiDashboard() {
    const root = document.getElementById('verifikasi-workspace');
    if (!root) return;

    const rows = root.querySelectorAll('.dash-queue-row[data-perizinan]');
    const detailCard = document.getElementById('verifikasi-detail-card');
    const detailForm = document.getElementById('form-keputusan-verifikasi');
    const catatanInput = document.getElementById('catatan-verifikasi');
    const catatanError = document.getElementById('catatan-verifikasi-error');
    const rejectBtn = document.getElementById('btn-keputusan-rejected');
    const approveBtn = document.getElementById('btn-keputusan-approved');
    const mapContainer = document.getElementById('verifikasi-mini-map');

    let miniMap = null;
    let miniMarker = null;

    function renderMiniMap(lat, lng) {
        if (!mapContainer) return;
        const numLat = Number(lat);
        const numLng = Number(lng);
        if (Number.isNaN(numLat) || Number.isNaN(numLng)) return;

        if (typeof window.L === 'undefined') {
            mapContainer.textContent = `Koordinat: ${numLat.toFixed(7)}, ${numLng.toFixed(7)} (Leaflet tidak tersedia)`;
            return;
        }

        if (!miniMap) {
            miniMap = window.L.map(mapContainer, {
                zoomControl: true,
                scrollWheelZoom: false,
            }).setView([numLat, numLng], 16);

            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(miniMap);

            miniMarker = window.L.marker([numLat, numLng]).addTo(miniMap);
        } else {
            miniMarker.setLatLng([numLat, numLng]);
            miniMap.setView([numLat, numLng], 16);
        }
    }

    const initialLat = mapContainer ? mapContainer.dataset.lat : '';
    const initialLng = mapContainer ? mapContainer.dataset.lng : '';
    if (initialLat && initialLng) {
        renderMiniMap(initialLat, initialLng);
    }

    function setBadgeElement(el, statusText, variantClass) {
        if (!el) return;
        el.className = `dash-badge ${variantClass}`;
        el.textContent = statusText;
    }

    function selectRow(row) {
        let data;
        try {
            data = JSON.parse(row.dataset.perizinan || '{}');
        } catch (e) {
            return;
        }

        rows.forEach((r) => r.classList.remove('is-active'));
        row.classList.add('is-active');

        const titleEl = document.getElementById('detail-nama-usaha');
        const statusBadgeEl = document.getElementById('detail-status-badge');
        const coordTextEl = document.getElementById('detail-koordinat-label');
        const fotoImg = document.getElementById('detail-foto-img');
        const fotoEmpty = document.getElementById('detail-foto-empty');
        const jenisEl = document.getElementById('detail-jenis-ukuran');
        const zonaJamEl = document.getElementById('detail-zona-jam');
        const zonaJamLabelEl = document.getElementById('detail-zona-jam-label');
        const jamMatchEl = document.getElementById('detail-jam-sesuai');
        const pemilikEl = document.getElementById('detail-pemilik');
        const actionNotice = document.getElementById('detail-decided-notice');
        const formWrap = document.getElementById('detail-decision-form-wrap');

        if (titleEl) titleEl.textContent = data.nama_usaha || '-';

        const badgeMap = {
            Pending: 'dash-badge--pending',
            Approved: 'dash-badge--legal',
            Rejected: 'dash-badge--rejected',
        };
        setBadgeElement(statusBadgeEl, data.status || 'Pending', badgeMap[data.status] || 'dash-badge--neutral');

        if (coordTextEl) {
            coordTextEl.textContent = `Titik Koordinat (${data.latitude}, ${data.longitude})`;
        }

        if (fotoImg && fotoEmpty) {
            if (data.foto_url) {
                fotoImg.src = data.foto_url;
                fotoImg.hidden = false;
                fotoEmpty.hidden = true;
            } else {
                fotoImg.hidden = true;
                fotoImg.removeAttribute('src');
                fotoEmpty.hidden = false;
            }
        }

        if (jenisEl) jenisEl.textContent = `${data.jenis_dagangan || '-'} · ${data.ukuran || '-'}`;
        if (zonaJamEl) zonaJamEl.textContent = `${data.nama_zona || '-'} · ${data.jam_lapak || '-'}`;
        if (zonaJamLabelEl) zonaJamLabelEl.textContent = `Jam di dalam jam zona (${data.zona_jam || 'Bebas'})`;
        if (pemilikEl) pemilikEl.textContent = `${data.pemilik_nama || '-'} · ${data.pemilik_hp || '-'}`;

        if (jamMatchEl) {
            if (data.jam_sesuai) {
                setBadgeElement(jamMatchEl, 'Ya (Sesuai)', 'dash-badge--legal');
            } else {
                setBadgeElement(jamMatchEl, 'Di luar jam zona', 'dash-badge--rejected');
            }
        }

        if (detailForm && data.action_url) {
            detailForm.action = data.action_url;
        }

        if (catatanInput) {
            catatanInput.value = '';
            catatanInput.setAttribute('aria-invalid', 'false');
        }
        if (catatanError) catatanError.hidden = true;

        const isPending = data.status === 'Pending';
        if (formWrap) formWrap.hidden = !isPending;
        if (actionNotice) {
            actionNotice.hidden = isPending;
            if (!isPending) {
                actionNotice.textContent = `Pengajuan ini sudah berstatus ${data.status}.${data.catatan ? ' Catatan: ' + data.catatan : ''}`;
            }
        }

        renderMiniMap(data.latitude, data.longitude);

        if (detailCard) {
            detailCard.classList.remove('dash-animate-in');
            void detailCard.offsetWidth;
            detailCard.classList.add('dash-animate-in');
        }
    }

    rows.forEach((row) => {
        row.addEventListener('click', () => selectRow(row));
        row.addEventListener('keydown', (ev) => {
            if (ev.key === 'Enter' || ev.key === ' ') {
                ev.preventDefault();
                selectRow(row);
            }
        });
    });

    if (detailForm && catatanInput) {
        let clickedStatus = 'Approved';
        if (approveBtn) {
            approveBtn.addEventListener('click', () => { clickedStatus = 'Approved'; });
        }
        if (rejectBtn) {
            rejectBtn.addEventListener('click', () => { clickedStatus = 'Rejected'; });
        }

        detailForm.addEventListener('submit', function (ev) {
            if (clickedStatus === 'Rejected' && catatanInput.value.trim() === '') {
                ev.preventDefault();
                catatanInput.setAttribute('aria-invalid', 'true');
                if (catatanError) {
                    catatanError.textContent = 'Catatan verifikasi wajib diisi saat menolak pengajuan (Rejected).';
                    catatanError.hidden = false;
                }
                catatanInput.focus();
            }
        });
    }
}

/* ==========================================================================
   4. Dasbor Retribusi Disperindag (Panel Terbitkan & Konfirmasi Inline)
   ========================================================================== */
function initRetribusiDashboard() {
    const workspace = document.getElementById('retribusi-workspace');
    if (!workspace) return;

    const toggleIssueBtn = document.getElementById('btn-toggle-terbitkan');
    const closeIssueBtn = document.getElementById('btn-batal-terbitkan');
    const issuePanel = document.getElementById('panel-terbitkan-tagihan');

    if (toggleIssueBtn && issuePanel) {
        toggleIssueBtn.addEventListener('click', function () {
            const willOpen = issuePanel.hidden;
            issuePanel.hidden = !willOpen;
            toggleIssueBtn.setAttribute('aria-expanded', String(willOpen));
            if (willOpen) {
                const periodeInput = document.getElementById('terbit-periode');
                if (periodeInput) periodeInput.focus();
            }
        });
    }

    if (closeIssueBtn && issuePanel && toggleIssueBtn) {
        closeIssueBtn.addEventListener('click', function () {
            issuePanel.hidden = true;
            toggleIssueBtn.setAttribute('aria-expanded', 'false');
            toggleIssueBtn.focus();
        });
    }

    workspace.querySelectorAll('[data-lunas-wrap]').forEach((wrap) => {
        const trigger = wrap.querySelector('[data-lunas-trigger]');
        const confirmBox = wrap.querySelector('[data-lunas-confirm]');
        const cancelBtn = wrap.querySelector('[data-lunas-cancel]');

        if (!trigger || !confirmBox) return;

        trigger.addEventListener('click', function () {
            trigger.hidden = true;
            confirmBox.hidden = false;
            const submitConfirm = confirmBox.querySelector('button[type="submit"]');
            if (submitConfirm) submitConfirm.focus();
        });

        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                confirmBox.hidden = true;
                trigger.hidden = false;
                trigger.focus();
            });
        }
    });
}