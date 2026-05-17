/**
 * admin_addproduct.js
 * - Category select toggles apparel vs non-apparel controls
 * - Add/Delete category (client-side UI helper)
 * - Variant matrix (size+gender combos OR custom rows), each row has name[] inputs
 *   that PHP reads as $_POST['variants'][n][size|color|variant_name|sku|price|stock]
 * - Image uploader with hover-to-add, main preview, 4 thumb boxes
 * - Tags drawer / collection toggle
 * - Form submits natively (POST multipart/form-data) — PHP handles the insert.
 */
document.addEventListener("DOMContentLoaded", () => {

    // ==========================================
    // 1. CATEGORY & UI TOGGLE
    // ==========================================
    const categorySelect       = document.getElementById("categorySelect");
    const apparelControls      = document.getElementById("apparelControls");
    const nonApparelControls   = document.getElementById("nonApparelControls");
    const addCustomVariantBtn  = document.getElementById("addCustomVariantBtn");

    const addCategoryBtn        = document.getElementById("addCategoryBtn");
    const deleteCategoryBtn     = document.getElementById("deleteCategoryBtn");
    const categoryActionBtns    = document.getElementById("categoryActionBtns");
    const newCategoryInputArea  = document.getElementById("newCategoryInputArea");
    const newCategoryNameInput  = document.getElementById("newCategoryName");
    const confirmAddCategoryBtn = document.getElementById("confirmAddCategory");
    const cancelAddCategoryBtn  = document.getElementById("cancelAddCategory");

    if (categorySelect) {
        const toggle = () => {
            if (categorySelect.value === "Lanyards" || categorySelect.value === "College Items") {
                apparelControls.style.display    = "none";
                nonApparelControls.style.display = "block";
                addCustomVariantBtn.style.display = "inline-flex";
            } else {
                apparelControls.style.display    = "flex";
                nonApparelControls.style.display = "none";
                addCustomVariantBtn.style.display = "none";
            }
        };
        categorySelect.addEventListener("change", toggle);
        toggle();
    }

    if (deleteCategoryBtn) {
        deleteCategoryBtn.addEventListener("click", () => {
            const sel = categorySelect.value;
            if (confirm(`Remove category "${sel}" from this dropdown?`)) {
                const opt = categorySelect.querySelector(`option[value="${sel}"]`);
                if (opt) opt.remove();
                categorySelect.dispatchEvent(new Event("change"));
            }
        });
    }

    if (addCategoryBtn) {
        addCategoryBtn.addEventListener("click", () => {
            categoryActionBtns.style.display   = "none";
            newCategoryInputArea.style.display = "block";
            newCategoryNameInput.focus();
        });
        cancelAddCategoryBtn.addEventListener("click", () => {
            newCategoryInputArea.style.display = "none";
            categoryActionBtns.style.display   = "flex";
            newCategoryNameInput.value = "";
        });
        confirmAddCategoryBtn.addEventListener("click", () => {
            const newCat = newCategoryNameInput.value.trim();
            if (!newCat) return;
            const opt = document.createElement("option");
            opt.value = newCat; opt.textContent = newCat;
            categorySelect.appendChild(opt);
            categorySelect.value = newCat;
            categorySelect.dispatchEvent(new Event("change"));
            cancelAddCategoryBtn.click();
        });
    }

    // ==========================================
    // 2. VARIANT MATRIX
    // ==========================================
    const nameInput             = document.getElementById("mainProductName");
    const nameWarning           = document.getElementById("nameWarning");
    const tableBody             = document.getElementById("variantTableBody");
    const addApparelVariantBtn  = document.getElementById("addApparelVariantBtn");

    const sizeBoxes   = document.querySelectorAll(".size-box");
    const genderBoxes = document.querySelectorAll(".gender-box");

    sizeBoxes.forEach(box => box.addEventListener("click", function () {
        sizeBoxes.forEach(b => b.classList.remove("active"));
        this.classList.add("active");
        checkApparelAddState();
    }));
    genderBoxes.forEach(box => box.addEventListener("click", function () {
        genderBoxes.forEach(b => b.classList.remove("active"));
        this.classList.add("active");
    }));

    function validateNameInput() {
        if (!nameInput.value.trim()) {
            nameInput.classList.add("input-error");
            if (nameWarning) nameWarning.style.display = "inline";
            nameInput.focus();
            return false;
        }
        return true;
    }
    if (nameInput) {
        nameInput.addEventListener("input", () => {
            nameInput.classList.remove("input-error");
            if (nameWarning) nameWarning.style.display = "none";
            checkApparelAddState();
        });
    }
    function checkApparelAddState() {
        const hasName = nameInput.value.trim() !== "";
        const hasSize = !!document.querySelector(".size-box.active");
        if (addApparelVariantBtn) addApparelVariantBtn.disabled = !(hasName && hasSize);
    }

    let rowCounter = 10000;
    function nextRowKey() { return 'new_' + (rowCounter++); }

    /**
     * Builds a variant <tr> whose inputs use name="variants[KEY][field]"
     * so PHP receives $_POST['variants'][KEY][field] as an array.
     */
    function createVariantRow({ variantName = "", size = "", gender = "", skuSuffix = "CUS" }) {
        const shortName = nameInput.value.trim().substring(0, 3).toUpperCase() || "PRD";
        const autoSKU   = `${shortName}-${skuSuffix}-${Math.floor(100 + Math.random() * 900)}`;
        const key       = nextRowKey();

        const row = document.createElement("tr");
        row.setAttribute("data-variant", variantName);
        row.innerHTML = `
            <td><input type="text"   name="variants[${key}][variant_name]" class="matrix-input" value="${variantName}" placeholder="Name"></td>
            <td><input type="text"   name="variants[${key}][sku]"          class="matrix-input" value="${autoSKU}"></td>
            <td><input type="number" step="0.01" name="variants[${key}][price]" class="matrix-input" placeholder="0.00"></td>
            <td><input type="number" name="variants[${key}][stock]"        class="matrix-input" value="0"></td>
            <td><input type="number" name="variants[${key}][low_stock]"    class="matrix-input" value="5"></td>
            <td>
                <input type="hidden" name="variants[${key}][size]"  value="${size}">
                <input type="hidden" name="variants[${key}][color]" value="${gender}">
                <button type="button" class="btn-delete-variant"><i class="fas fa-trash-alt"></i></button>
            </td>
        `;
        row.querySelector(".btn-delete-variant").addEventListener("click", () => {
            row.remove();
            if (!tableBody.children.length) {
                tableBody.innerHTML = '<tr class="empty-matrix-row"><td colspan="6">Select size & gender to add variant</td></tr>';
            }
        });
        return row;
    }

    if (addApparelVariantBtn) {
        addApparelVariantBtn.addEventListener("click", () => {
            const activeSize   = document.querySelector(".size-box.active");
            const activeGender = document.querySelector(".gender-box.active");
            if (!activeSize) return;

            const sizeStr   = activeSize.dataset.size;
            const genderStr = activeGender?.dataset.gender || "Unisex";
            const combo     = `${genderStr} - ${sizeStr}`;

            const exists = Array.from(tableBody.querySelectorAll("tr"))
                .some(r => r.dataset.variant === combo);
            if (exists) { alert(`The variant "${combo}" already exists.`); return; }

            tableBody.querySelector(".empty-matrix-row")?.remove();
            tableBody.appendChild(createVariantRow({
                variantName: combo,
                size: sizeStr,
                gender: genderStr,
                skuSuffix: `${genderStr.charAt(0)}-${sizeStr}`,
            }));
        });
    }

    if (addCustomVariantBtn && tableBody) {
        addCustomVariantBtn.addEventListener("click", () => {
            if (!validateNameInput()) return;
            tableBody.querySelector(".empty-matrix-row")?.remove();
            tableBody.appendChild(createVariantRow({ variantName: "", skuSuffix: "CUS" }));
        });
    }

    // Wire delete buttons in pre-rendered (edit mode) rows
    tableBody.querySelectorAll(".btn-delete-variant").forEach(btn => {
        btn.addEventListener("click", () => {
            btn.closest("tr").remove();
            if (!tableBody.children.length) {
                tableBody.innerHTML = '<tr class="empty-matrix-row"><td colspan="6">Select size & gender to add variant</td></tr>';
            }
        });
    });

    // ==========================================
    // 3. IMAGE UPLOADER
    // ==========================================
    const mainPreviewContainer = document.getElementById("mainPreviewContainer");
    const mainPreviewImage     = document.getElementById("mainPreviewImage");
    const imageUploadInput     = document.getElementById("imageUploadInput");
    const thumbBoxes           = document.querySelectorAll(".thumb-box");
    const initialMainImageSrc  = mainPreviewImage.src;

    function setMainPreview(src, hasImg) {
        mainPreviewImage.src = src;
        mainPreviewContainer.classList.toggle("has-image", !!hasImg);
    }
    function resetMainPreview() {
        thumbBoxes.forEach(tb => tb.classList.remove("active"));
        const firstFilled = document.querySelector(".thumb-box:not(.empty)");
        if (firstFilled) {
            const img = firstFilled.querySelector("img");
            setMainPreview(img.src, true);
            firstFilled.classList.add("active");
        } else {
            setMainPreview(initialMainImageSrc, false);
            thumbBoxes[0]?.classList.add("active");
        }
    }

    thumbBoxes.forEach(thumbBox => {
        thumbBox.onclick = function () {
            if (thumbBox.classList.contains("empty")) {
                imageUploadInput.click();
            } else {
                const img = thumbBox.querySelector("img");
                thumbBoxes.forEach(tb => tb.classList.remove("active"));
                thumbBox.classList.add("active");
                setMainPreview(img.src, true);
            }
        };
    });
    resetMainPreview();

    if (imageUploadInput) {
        imageUploadInput.addEventListener("change", (ev) => {
            const file = ev.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                const emptyThumb = document.querySelector(".thumb-box.empty");
                if (!emptyThumb) { alert("All 4 image slots are full. Delete one first."); return; }
                const src = e.target.result;
                const newImg = document.createElement("img");
                newImg.src = src;
                emptyThumb.appendChild(newImg);
                const del = document.createElement("button");
                del.type = "button";
                del.className = "delete-thumb-btn";
                del.innerHTML = '<i class="fas fa-times"></i>';
                del.onclick = (ev2) => {
                    ev2.stopPropagation();
                    newImg.remove(); del.remove();
                    emptyThumb.classList.add("empty"); emptyThumb.classList.remove("active");
                    resetMainPreview();
                };
                emptyThumb.appendChild(del);
                emptyThumb.classList.remove("empty");
                thumbBoxes.forEach(tb => tb.classList.remove("active"));
                emptyThumb.classList.add("active");
                setMainPreview(src, true);
            };
            reader.readAsDataURL(file);
            // The actual upload to the server is handled by the native form submit
            // (the <input type="file" name="image"> is part of the <form>).
        });
    }

    // ==========================================
    // 4. TAGS DRAWER
    // ==========================================
    const openTagsBtn       = document.getElementById("openTagsDrawerBtn");
    const tagsDrawerOverlay = document.getElementById("tagsDrawerOverlay");
    const cancelTagsDrawer  = document.getElementById("cancelTagsDrawer");
    const closeTagsXBtn     = document.getElementById("closeTagsDrawerBtn");
    const saveTagsDrawer    = document.getElementById("saveTagsDrawer");

    const closeDrawer = () => tagsDrawerOverlay?.classList.remove("show");

    if (openTagsBtn) openTagsBtn.addEventListener("click", () => tagsDrawerOverlay.classList.add("show"));
    [cancelTagsDrawer, closeTagsXBtn].forEach(btn => btn && btn.addEventListener("click", closeDrawer));
    if (tagsDrawerOverlay) tagsDrawerOverlay.addEventListener("click", e => { if (e.target === tagsDrawerOverlay) closeDrawer(); });

    document.querySelectorAll(".tag-chip").forEach(chip => {
        chip.addEventListener("click", function () { this.classList.toggle("active"); });
    });

    if (saveTagsDrawer) saveTagsDrawer.addEventListener("click", closeDrawer);

    const collectionToggle      = document.getElementById("collectionToggle");
    const collectionStatusLabel = document.getElementById("collectionStatusLabel");
    const collectionGroupArea   = document.getElementById("collectionGroupArea");
    if (collectionToggle) {
        collectionToggle.addEventListener("change", function () {
            collectionStatusLabel.textContent   = this.checked ? "On" : "Off";
            collectionGroupArea.style.display = this.checked ? "block" : "none";
        });
    }

    // ==========================================
    // 5. FORM SUBMIT (validate + submit natively)
    // ==========================================
    const form = document.getElementById("productForm");
    if (form) {
        form.addEventListener("submit", (e) => {
            if (!validateNameInput()) { e.preventDefault(); return; }
            // Let the form submit natively — PHP writes to DB and redirects.
        });
    }
});
