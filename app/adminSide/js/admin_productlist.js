/**
 * admin_productlist.js
 * - Renders variant / gender mini-pills from data-* attributes
 * - Filters pills by category (client-side)
 * - Real-time search (client-side)
 * - Wires Unpublish/Publish button -> admin_delete_product.php (AJAX)
 * - Notification pop-out
 */
document.addEventListener("DOMContentLoaded", () => {

    let allCards = Array.from(document.querySelectorAll(".landscape-card"));
    const filterPills = document.querySelectorAll(".filter-pill");
    const searchInput = document.querySelector(".list-search-input");

    const notifTrigger  = document.getElementById("notifTrigger");
    const notifPanel    = document.getElementById("notifPanel");
    const closeNotifBtn = document.getElementById("closeNotif");

    // =========================================
    // 1. MINI-PILLS (variants / genders)
    // =========================================
    function populateCardMiniBoxes(card) {
        const data = card.dataset;

        const variantsContainer = card.querySelector('.lc-mini-boxes[data-type="variants"]');
        if (variantsContainer) {
            variantsContainer.innerHTML = "";
            (data.variants || "")
                .split(",").map(s => s.trim()).filter(Boolean)
                .forEach(v => {
                    const span = document.createElement("span");
                    span.className = "lc-variant-pill";
                    span.textContent = v === "Standard" ? "STD" : v;
                    variantsContainer.appendChild(span);
                });
        }

        const gendersContainer = card.querySelector('.lc-mini-boxes[data-type="genders"]');
        if (gendersContainer) {
            gendersContainer.innerHTML = "";
            (data.genders || "U")
                .split(",").map(s => s.trim()).filter(Boolean)
                .forEach(g => {
                    const span = document.createElement("span");
                    span.className = "lc-gender-pill";
                    span.textContent = g.charAt(0).toUpperCase();
                    gendersContainer.appendChild(span);
                });
        }
    }
    allCards.forEach(populateCardMiniBoxes);

    // =========================================
    // 2. CARD OVERLAY
    // =========================================
    allCards.forEach(card => {
        card.addEventListener("click", function (e) {
            if (e.target.closest(".btn-overlay-update") ||
                e.target.closest(".btn-overlay-unpublish")) return;

            const showing = this.classList.contains("show-overlay");
            allCards.forEach(c => c.classList.remove("show-overlay"));
            if (!showing) this.classList.add("show-overlay");
        });
    });
    document.addEventListener("click", e => {
        if (!e.target.closest(".landscape-card")) {
            allCards.forEach(c => c.classList.remove("show-overlay"));
        }
    });

    // =========================================
    // 3. UNPUBLISH / PUBLISH (AJAX)
    // =========================================
    document.querySelectorAll(".btn-overlay-unpublish").forEach(btn => {
        btn.addEventListener("click", async (e) => {
            e.stopPropagation();
            const id     = btn.dataset.productId;
            const status = btn.dataset.currentStatus;
            const next   = status === "published" ? "unpublish" : "publish";
            if (!confirm(`Are you sure you want to ${next} this product?`)) return;

            btn.disabled = true;
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

            try {
                const resp = await fetch(`admin_delete_product.php?id=${id}&action=${next}`, {
                    headers: { "X-Requested-With": "XMLHttpRequest" }
                });
                const data = await resp.json();
                if (!data.ok) throw new Error(data.error || "Failed");

                // Update UI in place
                const card   = btn.closest(".landscape-card");
                const pill   = card.querySelector(".lc-status-pill");
                const newStatus = next === "unpublish" ? "unpublished" : "published";
                btn.dataset.currentStatus = newStatus;
                btn.innerHTML = `<i class="fas fa-eye${newStatus==='published'?'-slash':''}"></i> ${newStatus==='published'?'Unpublish':'Publish'}`;
                if (pill) {
                    pill.textContent = newStatus.charAt(0).toUpperCase()+newStatus.slice(1);
                    pill.className = `lc-status-pill ${newStatus}`;
                }
            } catch (err) {
                alert("Error: " + err.message);
                btn.innerHTML = original;
            } finally {
                btn.disabled = false;
            }
        });
    });

    // =========================================
    // 4. FILTER PILLS (client-side)
    // =========================================
    filterPills.forEach(pill => {
        pill.addEventListener("click", function () {
            filterPills.forEach(p => p.classList.remove("active"));
            this.classList.add("active");
            applyFilters();
        });
    });

    // =========================================
    // 5. SEARCH
    // =========================================
    if (searchInput) {
        searchInput.addEventListener("input", applyFilters);
    }

    function applyFilters() {
        const activeFilter = (document.querySelector(".filter-pill.active")?.dataset.filter || "all").toLowerCase();
        const q = (searchInput?.value || "").toLowerCase().trim();

        allCards.forEach(card => {
            const cat    = (card.dataset.category || "").toLowerCase();
            const name   = card.querySelector(".lc-name")?.textContent.toLowerCase() || "";
            const desc   = card.querySelector(".lc-description-preview")?.textContent.toLowerCase() || "";
            const matchCat = activeFilter === "all" || cat === activeFilter;
            const matchQ   = !q || name.includes(q) || desc.includes(q);
            card.style.display = (matchCat && matchQ) ? "" : "none";
        });
    }

    // =========================================
    // 6. NOTIFICATION POP-OUT
    // =========================================
    if (notifTrigger && notifPanel) {
        notifTrigger.addEventListener("click", (e) => {
            e.stopPropagation();
            notifPanel.classList.toggle("show");
        });
        if (closeNotifBtn) {
            closeNotifBtn.addEventListener("click", (e) => {
                e.stopPropagation();
                notifPanel.classList.remove("show");
            });
        }
        notifPanel.addEventListener("click", e => e.stopPropagation());
        document.addEventListener("click", () => notifPanel.classList.remove("show"));

        document.querySelectorAll(".notif-tabs .notif-tab").forEach(tab => {
            tab.addEventListener("click", function () {
                document.querySelectorAll(".notif-tabs .notif-tab").forEach(t => t.classList.remove("active"));
                this.classList.add("active");
            });
        });
    }
});
