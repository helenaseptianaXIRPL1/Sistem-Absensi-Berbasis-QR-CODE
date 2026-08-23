// Set tanggal banner
    document.getElementById("currentDate").innerHTML = `<i class="far fa-calendar-alt"></i> ${new Date().toLocaleDateString('id-ID', { weekday:'long', year:'numeric', month:'long', day:'numeric' })}`;

    function showToast(title, desc, variant = "info") {
        const toast = document.getElementById("toast");
        const toastTitle = document.getElementById("toastTitle");
        const toastDesc = document.getElementById("toastDesc");
        if (!toast || !toastTitle || !toastDesc) return;

        toast.classList.remove("toast-success", "toast-danger");
        if (variant === "success") toast.classList.add("toast-success");
        if (variant === "danger") toast.classList.add("toast-danger");

        toastTitle.textContent = title;
        toastDesc.textContent = desc || "";
        toast.classList.add("show");
        clearTimeout(showToast._t);
        showToast._t = setTimeout(() => toast.classList.remove("show"), 3800);
    }

    // ========== DATA NOTIFIKASI ==========
    const READ_KEY = "worky_notif_read_ids";
    const DISMISSED_KEY = "worky_notif_dismissed_ids";

    function safeJsonParse(value, fallback) {
        try { return JSON.parse(value); } catch { return fallback; }
    }

    function getReadSet() {
        return new Set(safeJsonParse(localStorage.getItem(READ_KEY) || "[]", []));
    }

    function setReadSet(readSet) {
        localStorage.setItem(READ_KEY, JSON.stringify(Array.from(readSet)));
    }

    function getDismissedSet() {
        return new Set(safeJsonParse(localStorage.getItem(DISMISSED_KEY) || "[]", []));
    }

    function setDismissedSet(dismissedSet) {
        localStorage.setItem(DISMISSED_KEY, JSON.stringify(Array.from(dismissedSet)));
    }

    function readSubmissions() {
        const subs = [];
        const att = window.serverAttendance || [];
        att.forEach(rec => {
            const dbStatus = (rec.status || '').toLowerCase();
            if (dbStatus === 'izin' || dbStatus === 'sakit') {
                const formattedDate = new Date(rec.tanggal).toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' });
                subs.push({
                    id: rec.tanggal,
                    isoDate: rec.tanggal,
                    date: formattedDate,
                    type: dbStatus === 'izin' ? 'Izin' : 'Sakit',
                    reason: rec.alasan || '-',
                    status: rec.approval_status || 'pending',
                    created_at: rec.created_at,
                });
            }
        });

        const lembur = window.serverLembur || [];
        lembur.forEach(rec => {
            const formattedDate = new Date(rec.tanggal).toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' });
            subs.push({
                id: 'lembur_' + rec.tanggal,
                isoDate: rec.tanggal,
                date: formattedDate,
                type: 'Lembur',
                reason: `Durasi: ${rec.durasi} jam | ${rec.alasan || '-'}`,
                status: rec.status,
                created_at: rec.created_at,
            });
        });
        return subs;
    }

    function normalizeSubmissionStatus(s) {
        const raw = (s.status || "").toLowerCase();
        if (raw === "pending" || raw === "menunggu") return "pending";
        if (raw === "disetujui" || raw === "approved") return "approved";
        if (raw === "ditolak" || raw === "rejected") return "rejected";
        return "pending";
    }

    function buildNotifications() {
        const dismissed = getDismissedSet();
        const readSet = getReadSet();

        const now = Date.now();
        const seededInfo = [
            {
                id: "sys_welcome",
                kind: "info",
                category: "system",
                title: "Selamat datang di WORKY",
                message: "Semua notifikasi tersimpan di perangkat ini. Kamu bisa tandai sebagai dibaca atau hapus.",
                time: now - 1000 * 60 * 60 * 4,
            },
            {
                id: "sys_profile",
                kind: "warn",
                category: "system",
                title: "Cek data profil",
                message: "Pastikan nama, email, dan nomor HP sudah benar agar update HR tidak terlewat.",
                time: now - 1000 * 60 * 60 * 26,
            },
        ];

        const submissions = readSubmissions().slice().reverse();
        const subNotifs = submissions.map((s, idx) => {
            const id = s.id ? `sub_${s.id}` : `sub_idx_${idx}_${(s.isoDate || s.date || "na")}`;
            const status = normalizeSubmissionStatus(s);
            const title = `${s.type || "Pengajuan"} • ${s.date || s.isoDate || "-"}`;
            const message = s.reason ? s.reason : "Tidak ada keterangan.";
            const kind = status === "approved" ? "success" : (status === "rejected" ? "danger" : "warn");
            const time = s.created_at ? Date.parse(s.created_at) : (s.isoDate ? Date.parse(s.isoDate) : now - 1000 * 60 * (30 + idx * 5));
            return { id, kind, category: "request", status, title, message, time: Number.isFinite(time) ? time : (now - 1000 * 60 * (30 + idx * 5)) };
        });

        const all = [...subNotifs, ...seededInfo]
            .filter(n => !dismissed.has(n.id))
            .map(n => ({ ...n, read: readSet.has(n.id) }))
            .sort((a, b) => (b.time || 0) - (a.time || 0));

        return all;
    }

    function formatRelativeTime(ts) {
        if (!ts) return "-";
        const diff = Date.now() - ts;
        const sec = Math.floor(diff / 1000);
        if (sec < 60) return `${sec} dtk lalu`;
        const min = Math.floor(sec / 60);
        if (min < 60) return `${min} mnt lalu`;
        const hr = Math.floor(min / 60);
        if (hr < 24) return `${hr} jam lalu`;
        const day = Math.floor(hr / 24);
        return `${day} hari lalu`;
    }

    function iconForKind(kind) {
        if (kind === "success") return { cls: "ic-success", icon: "fa-check-circle" };
        if (kind === "danger") return { cls: "ic-danger", icon: "fa-xmark-circle" };
        if (kind === "warn") return { cls: "ic-warn", icon: "fa-clock" };
        return { cls: "ic-info", icon: "fa-circle-info" };
    }

    function renderStats(notifs) {
        const total = notifs.length;
        const unread = notifs.filter(n => !n.read).length;
        const requests = notifs.filter(n => n.category === "request").length;

        const row = document.getElementById("notifStatsRow");
        if (!row) return;
        row.innerHTML = `
            <div class="stat-card-employee">
                <div class="stat-left">
                    <h4>TOTAL NOTIFIKASI</h4>
                    <div class="stat-number">${total}</div>
                </div>
                <div class="stat-icon-employee"><i class="fas fa-inbox"></i></div>
            </div>
            <div class="stat-card-employee">
                <div class="stat-left">
                    <h4>BELUM DIBACA</h4>
                    <div class="stat-number">${unread}</div>
                </div>
                <div class="stat-icon-employee"><i class="fas fa-envelope"></i></div>
            </div>
            <div class="stat-card-employee">
                <div class="stat-left">
                    <h4>PENGAJUAN</h4>
                    <div class="stat-number">${requests}</div>
                </div>
                <div class="stat-icon-employee"><i class="fas fa-file-signature"></i></div>
            </div>
        `;
    }

    function renderSummary(notifs) {
        const pending = notifs.filter(n => n.category === "request" && n.status === "pending").length;
        const approved = notifs.filter(n => n.category === "request" && n.status === "approved").length;
        const rejected = notifs.filter(n => n.category === "request" && n.status === "rejected").length;

        const el = document.getElementById("notifSummary");
        if (!el) return;
        el.innerHTML = `
            <div class="history-mini"><div class="label">Menunggu</div><div class="value">${pending}</div></div>
            <div class="history-mini"><div class="label">Disetujui</div><div class="value">${approved}</div></div>
            <div class="history-mini"><div class="label">Ditolak</div><div class="value">${rejected}</div></div>
        `;
    }

    function setActiveTab(filter) {
        const tabs = [
            document.getElementById("tabAll"),
            document.getElementById("tabUnread"),
            document.getElementById("tabRequests"),
        ];
        for (const t of tabs) {
            if (!t) continue;
            t.classList.toggle("active", t.dataset.filter === filter);
        }
        localStorage.setItem("worky_notif_filter", filter);
    }

    function getActiveFilter() {
        return localStorage.getItem("worky_notif_filter") || "all";
    }

    function applyFilter(notifs, filter) {
        if (filter === "unread") return notifs.filter(n => !n.read);
        if (filter === "requests") return notifs.filter(n => n.category === "request");
        return notifs;
    }

    function renderList(notifs) {
        const filter = getActiveFilter();
        setActiveTab(filter);

        const list = document.getElementById("notifList");
        if (!list) return;
        const filtered = applyFilter(notifs, filter);
        if (!filtered.length) {
            list.innerHTML = `<div class="history-empty">Tidak ada notifikasi untuk filter ini.</div>`;
            return;
        }

        list.innerHTML = filtered.map(n => {
            const { cls, icon } = iconForKind(n.kind);
            const unreadDot = n.read ? "" : `<span class="dot" title="Belum dibaca"></span>`;
            const rightBadge = n.category === "request"
                ? `<span class="badge-status ${n.status === "pending" ? "badge-pending" : (n.status === "approved" ? "badge-approved" : "badge-rejected")}">
                        ${n.status === "pending" ? "Menunggu" : (n.status === "approved" ? "Disetujui" : "Ditolak")}
                   </span>`
                : `<span class="badge-status badge-approved" style="background:#f1f5f9;color:#0f172a;border-color:#e2e8f0;">Info</span>`;

            return `
                <div class="notif-item ${n.read ? "" : "unread"}" data-id="${n.id}">
                    <div class="notif-meta">
                        <div class="notif-ic ${cls}"><i class="fas ${icon}"></i></div>
                        <div class="notif-content">
                            <div class="notif-headline">${n.title}</div>
                            <div class="notif-desc">${n.message}</div>
                            <div class="notif-foot">
                                ${unreadDot}
                                <span>${formatRelativeTime(n.time)}</span>
                                <span>•</span>
                                <span>${new Date(n.time || Date.now()).toLocaleString("id-ID", { hour12: false })}</span>
                            </div>
                        </div>
                    </div>
                    <div class="notif-right">
                        ${rightBadge}
                        <div style="display:flex; gap:8px;">
                            <button class="mini-btn" data-action="toggleRead" title="${n.read ? "Tandai belum dibaca" : "Tandai dibaca"}" type="button">
                                <i class="fas ${n.read ? "fa-envelope-open" : "fa-envelope"}"></i>
                            </button>
                            <button class="mini-btn" data-action="dismiss" title="Hapus notifikasi" type="button">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join("");
    }

    function toggleRead(id) {
        const readSet = getReadSet();
        if (readSet.has(id)) readSet.delete(id);
        else readSet.add(id);
        setReadSet(readSet);
    }

    function dismiss(id) {
        const dismissed = getDismissedSet();
        dismissed.add(id);
        setDismissedSet(dismissed);
    }

    function markAllRead(notifs) {
        const readSet = getReadSet();
        for (const n of notifs) readSet.add(n.id);
        setReadSet(readSet);
    }

    function clearAll(notifs) {
        const dismissed = getDismissedSet();
        for (const n of notifs) dismissed.add(n.id);
        setDismissedSet(dismissed);
    }

    function renderAll() {
        const notifs = buildNotifications();
        renderStats(notifs);
        renderSummary(notifs);
        renderList(notifs);
        const unread = notifs.filter(n => !n.read).length;
        const sub = document.getElementById("notifSubTitle");
        if (sub) sub.textContent = unread ? `${unread} notifikasi belum dibaca` : "Semua notifikasi sudah dibaca";
    }

    // Sidebar Logic (dijaga null-check biar gak nge-crash kalau markup sidebar beda)
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const toggleIcon = document.getElementById('toggleIcon');
    let isExpanded = false;
    if (toggleBtn && sidebar && toggleIcon) {
        toggleBtn.addEventListener('click', () => {
            isExpanded = !isExpanded;
            if(isExpanded) {
                sidebar.classList.add('expanded');
                toggleIcon.classList.remove('fa-chevron-right');
                toggleIcon.classList.add('fa-chevron-left');
            } else {
                sidebar.classList.remove('expanded');
                toggleIcon.classList.remove('fa-chevron-left');
                toggleIcon.classList.add('fa-chevron-right');
            }
        });
    }

    const mobileToggle = document.getElementById('mobileMenuToggle');
    const overlay = document.getElementById('sidebarOverlay');
    if (mobileToggle && sidebar && overlay) {
        mobileToggle.addEventListener('click', () => {
            sidebar.classList.add('mobile-open');
            overlay.classList.add('active');
        });
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
        });
        window.addEventListener('resize', () => {
            if(window.innerWidth > 768) {
                sidebar.classList.remove('mobile-open');
                overlay.classList.remove('active');
            }
        });
    }

    // Initialize
    function init() {
        // filter tabs
        const tabAll = document.getElementById("tabAll");
        const tabUnread = document.getElementById("tabUnread");
        const tabRequests = document.getElementById("tabRequests");
        const tabs = [tabAll, tabUnread, tabRequests].filter(Boolean);
        for (const t of tabs) {
            t.addEventListener("click", () => {
                setActiveTab(t.dataset.filter || "all");
                renderAll();
            });
        }

        // actions
        const markAllReadBtn = document.getElementById("markAllReadBtn");
        if (markAllReadBtn) {
            markAllReadBtn.addEventListener("click", () => {
                const notifs = buildNotifications();
                markAllRead(notifs);
                showToast("Berhasil", "Semua notifikasi ditandai sebagai dibaca.", "success");
                renderAll();
            });
        }

        const clearAllBtn = document.getElementById("clearAllBtn");
        if (clearAllBtn) {
            clearAllBtn.addEventListener("click", () => {
                const notifs = buildNotifications();
                clearAll(notifs);
                showToast("Dihapus", "Semua notifikasi disembunyikan.", "danger");
                renderAll();
            });
        }

        // event delegation list buttons
        const notifList = document.getElementById("notifList");
        if (notifList) {
            notifList.addEventListener("click", (e) => {
                const btn = e.target.closest("button");
                if (!btn) return;
                const action = btn.dataset.action;
                const item = btn.closest(".notif-item");
                if (!item) return;
                const id = item.dataset.id;
                if (!id) return;

                if (action === "toggleRead") {
                    toggleRead(id);
                    renderAll();
                    return;
                }
                if (action === "dismiss") {
                    dismiss(id);
                    renderAll();
                    return;
                }
            });
        }

        // restore filter
        const f = getActiveFilter();
        setActiveTab(f);

        // snapshot: toast bila status pengajuan berubah
        const subs = readSubmissions().slice().reverse();
        const prev = safeJsonParse(localStorage.getItem("worky_submissions_snapshot") || "{}", {});
        const next = {};
        let changed = null;
        for (const s of subs) {
            const sid = s.id ? `sub_${s.id}` : null;
            if (!sid) continue;
            const st = normalizeSubmissionStatus(s);
            next[sid] = st;
            if (prev[sid] && prev[sid] !== st) { changed = { ...s, _sid: sid, _st: st }; break; }
        }
        localStorage.setItem("worky_submissions_snapshot", JSON.stringify(next));
        if (changed) {
            if (changed._st === "approved") showToast("Pengajuan Disetujui", `${changed.type || "Pengajuan"} • ${changed.date || changed.isoDate || "-"}`, "success");
            if (changed._st === "rejected") showToast("Pengajuan Ditolak", `${changed.type || "Pengajuan"} • ${changed.date || changed.isoDate || "-"}`, "danger");
        }

        renderAll();
        setInterval(renderAll, 5000);
    }

    init();
