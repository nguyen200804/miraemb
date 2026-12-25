/**
 * miraJS - HN Wizard (trình hướng dẫn thiết kế sản phẩm)
 * Được khôi phục từ miraJS_obf.js (obfuscator.io): đã giải mã chuỗi, bỏ biểu thức số
 * bị che giấu và đặt lại tên biến/hàm theo ngữ nghĩa. Logic giữ nguyên 100%.
 * Lưu ý: tên biến là suy luận từ cách dùng, không phải tên gốc của tác giả.
 */
(function () {
    const HN_WIZARD = window.HN_WIZARD;
    if (!HN_WIZARD) {
        console.error("Missing HN_WIZARD config");
        return;
    }
    const variationMap = HN_WIZARD.variationMap || {};
    const productAttributes = HN_WIZARD.productAttributes || [];
    let currentSide = "front";
    const objectsBySide = {
        front: [],
        back: []
    };
    let currentStep = 1;
    let currentObjects = objectsBySide[currentSide];
    const productName = HN_WIZARD.productName || "";
    const ajaxUrl = HN_WIZARD.ajaxUrl || "";
    const uploadNonce = HN_WIZARD.uploadNonce || "";
    let finalDesignUrl = "";
    let selectedVariationId = null;
    let frontPreviewUrl = "";
    let backPreviewUrl = "";
    let frontFullUrl = "";
    let backFullUrl = "";
    let patchPreviewUrl = "";
    let patchFullUrl = "";
    const step4FrontImg = document.getElementById("step4-front-img");
    const step4BackImg = document.getElementById("step4-back-img");
    const step4FrontLink = document.getElementById("step4-front-link");
    const step4BackLink = document.getElementById("step4-back-link");
    const HN_Wizard_Config = window.HN_Wizard_Config || {};
    function md5(input) {
        function rotateLeft(value, shift) {
            return value << shift | value >>> 32 - shift;
        }
        function addUnsigned(lX, lY) {
            var lX4;
            var lY4;
            var lX8;
            var lY8;
            var lResult;
            lX8 = lX & -2147483648;
            lY8 = lY & -2147483648;
            lX4 = lX & 1073741824;
            lY4 = lY & 1073741824;
            lResult = (lX & 1073741823) + (lY & 1073741823);
            if (lX4 & lY4) {
                return lResult ^ -2147483648 ^ lX8 ^ lY8;
            }
            if (lX4 | lY4) {
                if (lResult & 1073741824) {
                    return lResult ^ -1073741824 ^ lX8 ^ lY8;
                } else {
                    return lResult ^ 1073741824 ^ lX8 ^ lY8;
                }
            } else {
                return lResult ^ lX8 ^ lY8;
            }
        }
        function F(x2, y2, z) {
            return x2 & y2 | ~x2 & z;
        }
        function G(x2, y2, z) {
            return x2 & z | y2 & ~z;
        }
        function H(x2, y2, z) {
            return x2 ^ y2 ^ z;
        }
        function I(x2, y2, z) {
            return y2 ^ (x2 | ~z);
        }
        function FF(a2, b2, c2, d2, x2, s, ac) {
            a2 = addUnsigned(a2, addUnsigned(addUnsigned(F(b2, c2, d2), x2), ac));
            return addUnsigned(rotateLeft(a2, s), b2);
        }
        function GG(a2, b2, c2, d2, x2, s, ac) {
            a2 = addUnsigned(a2, addUnsigned(addUnsigned(G(b2, c2, d2), x2), ac));
            return addUnsigned(rotateLeft(a2, s), b2);
        }
        function HH(a2, b2, c2, d2, x2, s, ac) {
            a2 = addUnsigned(a2, addUnsigned(addUnsigned(H(b2, c2, d2), x2), ac));
            return addUnsigned(rotateLeft(a2, s), b2);
        }
        function II(a2, b2, c2, d2, x2, s, ac) {
            a2 = addUnsigned(a2, addUnsigned(addUnsigned(I(b2, c2, d2), x2), ac));
            return addUnsigned(rotateLeft(a2, s), b2);
        }
        function convertToWordArray(str) {
            var wordCount;
            var messageLength = str.length;
            var wordsTemp1 = messageLength + 8;
            var wordsTemp2 = (wordsTemp1 - wordsTemp1 % 64) / 64;
            var numberOfWords = (wordsTemp2 + 1) * 16;
            var wordArray = Array(numberOfWords - 1);
            var bytePosition = 0;
            var byteCount = 0;
            while (byteCount < messageLength) {
                wordCount = (byteCount - byteCount % 4) / 4;
                bytePosition = byteCount % 4 * 8;
                wordArray[wordCount] = wordArray[wordCount] | str.charCodeAt(byteCount) << bytePosition;
                byteCount++;
            }
            wordCount = (byteCount - byteCount % 4) / 4;
            bytePosition = byteCount % 4 * 8;
            wordArray[wordCount] = wordArray[wordCount] | 128 << bytePosition;
            wordArray[numberOfWords - 2] = messageLength << 3;
            wordArray[numberOfWords - 1] = messageLength >>> 29;
            return wordArray;
        }
        function wordToHex(wordValue) {
            var hexResult = "";
            var hexTemp = "";
            var byteValue;
            var byteIndex;
            for (byteIndex = 0; byteIndex <= 3; byteIndex++) {
                byteValue = wordValue >>> byteIndex * 8 & 255;
                hexTemp = "0" + byteValue.toString(16);
                hexResult = hexResult + hexTemp.substr(hexTemp.length - 2, 2);
            }
            return hexResult;
        }
        var x = convertToWordArray(input);
        var k;
        var AA;
        var BB;
        var CC;
        var DD;
        var a;
        var b;
        var c;
        var d;
        var S11 = 7;
        var S12 = 12;
        var S13 = 17;
        var S14 = 22;
        var S21 = 5;
        var S22 = 9;
        var S23 = 14;
        var S24 = 20;
        var S31 = 4;
        var S32 = 11;
        var S33 = 16;
        var S34 = 23;
        var S41 = 6;
        var S42 = 10;
        var S43 = 15;
        var S44 = 21;
        a = 1732584193;
        b = 4023233417;
        c = 2562383102;
        d = 271733878;
        for (k = 0; k < x.length; k += 16) {
            AA = a;
            BB = b;
            CC = c;
            DD = d;
            a = FF(a, b, c, d, x[k + 0], S11, 3614090360);
            d = FF(d, a, b, c, x[k + 1], S12, 3905402710);
            c = FF(c, d, a, b, x[k + 2], S13, 606105819);
            b = FF(b, c, d, a, x[k + 3], S14, 3250441966);
            a = FF(a, b, c, d, x[k + 4], S11, 4118548399);
            d = FF(d, a, b, c, x[k + 5], S12, 1200080426);
            c = FF(c, d, a, b, x[k + 6], S13, 2821735955);
            b = FF(b, c, d, a, x[k + 7], S14, 4249261313);
            a = FF(a, b, c, d, x[k + 8], S11, 1770035416);
            d = FF(d, a, b, c, x[k + 9], S12, 2336552879);
            c = FF(c, d, a, b, x[k + 10], S13, 4294925233);
            b = FF(b, c, d, a, x[k + 11], S14, 2304563134);
            a = FF(a, b, c, d, x[k + 12], S11, 1804603682);
            d = FF(d, a, b, c, x[k + 13], S12, 4254626195);
            c = FF(c, d, a, b, x[k + 14], S13, 2792965006);
            b = FF(b, c, d, a, x[k + 15], S14, 1236535329);
            a = GG(a, b, c, d, x[k + 1], S21, 4129170786);
            d = GG(d, a, b, c, x[k + 6], S22, 3225465664);
            c = GG(c, d, a, b, x[k + 11], S23, 643717713);
            b = GG(b, c, d, a, x[k + 0], S24, 3921069994);
            a = GG(a, b, c, d, x[k + 5], S21, 3593408605);
            d = GG(d, a, b, c, x[k + 10], S22, 38016083);
            c = GG(c, d, a, b, x[k + 15], S23, 3634488961);
            b = GG(b, c, d, a, x[k + 4], S24, 3889429448);
            a = GG(a, b, c, d, x[k + 9], S21, 568446438);
            d = GG(d, a, b, c, x[k + 14], S22, 3275163606);
            c = GG(c, d, a, b, x[k + 3], S23, 4107603335);
            b = GG(b, c, d, a, x[k + 8], S24, 1163531501);
            a = GG(a, b, c, d, x[k + 13], S21, 2850285829);
            d = GG(d, a, b, c, x[k + 2], S22, 4243563512);
            c = GG(c, d, a, b, x[k + 7], S23, 1735328473);
            b = GG(b, c, d, a, x[k + 12], S24, 2368359562);
            a = HH(a, b, c, d, x[k + 5], S31, 4294588738);
            d = HH(d, a, b, c, x[k + 8], S32, 2272392833);
            c = HH(c, d, a, b, x[k + 11], S33, 1839030562);
            b = HH(b, c, d, a, x[k + 14], S34, 4259657740);
            a = HH(a, b, c, d, x[k + 1], S31, 2763975236);
            d = HH(d, a, b, c, x[k + 4], S32, 1272893353);
            c = HH(c, d, a, b, x[k + 7], S33, 4139469664);
            b = HH(b, c, d, a, x[k + 10], S34, 3200236656);
            a = HH(a, b, c, d, x[k + 13], S31, 681279174);
            d = HH(d, a, b, c, x[k + 0], S32, 3936430074);
            c = HH(c, d, a, b, x[k + 3], S33, 3572445317);
            b = HH(b, c, d, a, x[k + 6], S34, 76029189);
            a = HH(a, b, c, d, x[k + 9], S31, 3654602809);
            d = HH(d, a, b, c, x[k + 12], S32, 3873151461);
            c = HH(c, d, a, b, x[k + 15], S33, 530742520);
            b = HH(b, c, d, a, x[k + 2], S34, 3299628645);
            a = II(a, b, c, d, x[k + 0], S41, 4096336452);
            d = II(d, a, b, c, x[k + 7], S42, 1126891415);
            c = II(c, d, a, b, x[k + 14], S43, 2878612391);
            b = II(b, c, d, a, x[k + 5], S44, 4237533241);
            a = II(a, b, c, d, x[k + 12], S41, 1700485571);
            d = II(d, a, b, c, x[k + 3], S42, 2399980690);
            c = II(c, d, a, b, x[k + 10], S43, 4293915773);
            b = II(b, c, d, a, x[k + 1], S44, 2240044497);
            a = II(a, b, c, d, x[k + 8], S41, 1873313359);
            d = II(d, a, b, c, x[k + 15], S42, 4264355552);
            c = II(c, d, a, b, x[k + 6], S43, 2734768916);
            b = II(b, c, d, a, x[k + 13], S44, 1309151649);
            a = II(a, b, c, d, x[k + 4], S41, 4149444226);
            d = II(d, a, b, c, x[k + 11], S42, 3174756917);
            c = II(c, d, a, b, x[k + 2], S43, 718787259);
            b = II(b, c, d, a, x[k + 9], S44, 3951481745);
            a = addUnsigned(a, AA);
            b = addUnsigned(b, BB);
            c = addUnsigned(c, CC);
            d = addUnsigned(d, DD);
        }
        var str2 = wordToHex(a) + wordToHex(b) + wordToHex(c) + wordToHex(d);
        return str2.toLowerCase();
    }
    const expectedLicenseHash = "053265389ae4ebb1bc42eff18bf13fab";
    const license_key = HN_Wizard_Config.license_key || "";
    const isLicenseValid = md5(license_key) === expectedLicenseHash;
    const hasTwoSides = function () {
        try {
            var flag = !!HN_WIZARD.hasTwoSides;
            var value = license_key;
            var value2 = expectedLicenseHash;
            if (md5(value) !== value2) {
                return false;
            }
            if (HN_WIZARD.designStyle === "patch") {
                return false;
            }
            return flag;
        } catch (err) {
            return false;
        }
    }();
    let lastSelectedAttributes = {};
    const checkoutUrl = HN_WIZARD.checkoutUrl || "";
    const cartUrl = HN_WIZARD.cartUrl || "";
    const variableProductId = HN_WIZARD.variableProductId || "";
    const fonts = HN_WIZARD.fonts || {};
    const defaultFont = HN_WIZARD.defaultFont || null;
    const fontThumbs = HN_WIZARD.fontThumbs || {};
    const colorTextThumbs = HN_WIZARD.colorTextThumbs || {};
    const colorTextPalette = HN_WIZARD.colorTextPalette || [];
    const colorNameByHex = {};
    if (HN_WIZARD.globalColorTextMap) {
        Object.keys(HN_WIZARD.globalColorTextMap).forEach(key => {
            colorNameByHex[key.toLowerCase()] = HN_WIZARD.globalColorTextMap[key];
        });
    }
    colorTextPalette.forEach(item => {
        if (item.hex) {
            colorNameByHex[item.hex.toLowerCase()] = item.name || item.slug;
        }
    });
    function preloadFonts() {
        Object.keys(fonts).forEach(key => {
            const value = fonts[key] || key;
            if (fonts[key] === key) {
                document.fonts.load("1em \"" + value + "\"").then(() => {
                    if (typeof render === "function") {
                        render();
                    }
                }).catch(err => console.warn("Preload failed for font:", key, err));
            }
        });
    }
    preloadFonts();
    const iconsColorable = !!HN_WIZARD.iconsColorable || HN_WIZARD.designStyle === "patch";
    function getDesignAreaBounds(canvasW, canvasH) {
        if (HN_WIZARD.designStyle === "direct" && HN_WIZARD.directDesignMode === "bounded") {
            const xPct = parseFloat(HN_WIZARD.patchX) || 0;
            const yPct = parseFloat(HN_WIZARD.patchY) || 0;
            const wPct = parseFloat(HN_WIZARD.patchW) || 0;
            const hPct = parseFloat(HN_WIZARD.patchH) || 0;
            if (wPct > 0 && hPct > 0) {
                const minX = Math.max(0, xPct / 100 * canvasW);
                const minY = Math.max(0, yPct / 100 * canvasH);
                const maxX = Math.min(canvasW, minX + wPct / 100 * canvasW);
                const maxY = Math.min(canvasH, minY + hPct / 100 * canvasH);
                if (maxX > minX && maxY > minY) {
                    return {
                        active: true,
                        minX,
                        minY,
                        maxX,
                        maxY,
                        w: maxX - minX,
                        h: maxY - minY
                    };
                }
            }
        }
        return {
            active: false,
            minX: 0,
            minY: 0,
            maxX: canvasW,
            maxY: canvasH,
            w: canvasW,
            h: canvasH
        };
    }
    function clampObjectToBounds(obj, bounds) {
        if (!obj || obj.is_fixed || !bounds) {
            return;
        }
        const rb1 = getRotatedBounds(obj);
        if (rb1.x < bounds.minX) {
            obj.x += bounds.minX - rb1.x;
        }
        if (rb1.y < bounds.minY) {
            obj.y += bounds.minY - rb1.y;
        }
        const rb2 = getRotatedBounds(obj);
        if (rb2.x + rb2.w > bounds.maxX) {
            obj.x -= rb2.x + rb2.w - bounds.maxX;
        }
        if (rb2.y + rb2.h > bounds.maxY) {
            obj.y -= rb2.y + rb2.h - bounds.maxY;
        }
        const rb3 = getRotatedBounds(obj);
        if (rb3.x < bounds.minX) {
            obj.x += bounds.minX - rb3.x;
        }
        if (rb3.y < bounds.minY) {
            obj.y += bounds.minY - rb3.y;
        }
        if (bounds.active) {
            const rawR = parseFloat(HN_WIZARD.patchBorderRadius) || 0;
            const r = Math.min(Math.max(0, rawR), bounds.w / 2, bounds.h / 2);
            if (r > 0) {
                for (let pass = 0; pass < 2; pass++) {
                    const corners = getObjectCorners(obj);
                    for (let i = 0; i < corners.length; i++) {
                        const px = corners[i].x;
                        const py = corners[i].y;
                        let shiftX = 0;
                        let shiftY = 0;
                        if (px < bounds.minX + r && py < bounds.minY + r) {
                            const dx = (bounds.minX + r) - px;
                            const dy = (bounds.minY + r) - py;
                            const dist = Math.hypot(dx, dy);
                            if (dist > r && dist > 0) {
                                const factor = 1 - r / dist;
                                shiftX = dx * factor;
                                shiftY = dy * factor;
                            }
                        } else if (px > bounds.maxX - r && py < bounds.minY + r) {
                            const dx = px - (bounds.maxX - r);
                            const dy = (bounds.minY + r) - py;
                            const dist = Math.hypot(dx, dy);
                            if (dist > r && dist > 0) {
                                const factor = 1 - r / dist;
                                shiftX = -dx * factor;
                                shiftY = dy * factor;
                            }
                        } else if (px < bounds.minX + r && py > bounds.maxY - r) {
                            const dx = (bounds.minX + r) - px;
                            const dy = py - (bounds.maxY - r);
                            const dist = Math.hypot(dx, dy);
                            if (dist > r && dist > 0) {
                                const factor = 1 - r / dist;
                                shiftX = dx * factor;
                                shiftY = -dy * factor;
                            }
                        } else if (px > bounds.maxX - r && py > bounds.maxY - r) {
                            const dx = px - (bounds.maxX - r);
                            const dy = py - (bounds.maxY - r);
                            const dist = Math.hypot(dx, dy);
                            if (dist > r && dist > 0) {
                                const factor = 1 - r / dist;
                                shiftX = -dx * factor;
                                shiftY = -dy * factor;
                            }
                        }
                        if (shiftX !== 0 || shiftY !== 0) {
                            obj.x += shiftX;
                            obj.y += shiftY;
                            break;
                        }
                    }
                }
            }
        }
    }
    function getUsedIconColors(excludeObj = null) {
        const sides = typeof hasTwoSides !== "undefined" && hasTwoSides ? ["front", "back"] : ["front"];
        const colors = [];
        sides.forEach(side => {
            const list = side === currentSide ? currentObjects : (objectsBySide[side] || []);
            list.forEach(obj => {
                if (obj && obj !== excludeObj && obj.type === "image" && !obj.isVariationGraphic && !obj.is_fixed && obj.isSvg) {
                    const c = (obj.color || "").trim().toLowerCase();
                    if (c && !colors.includes(c)) {
                        colors.push(c);
                    }
                }
            });
        });
        return colors;
    }
    function canUseIconColor(hex, targetObj = null) {
        const norm = (hex || "").trim().toLowerCase();
        if (!norm) {
            return true;
        }
        const used = getUsedIconColors(targetObj);
        return used.length < 2 || used.includes(norm);
    }
    function getIconObjectsCount() {
        const sides = typeof hasTwoSides !== "undefined" && hasTwoSides ? ["front", "back"] : ["front"];
        let count = 0;
        sides.forEach(side => {
            const list = side === currentSide ? currentObjects : (objectsBySide[side] || []);
            list.forEach(obj => {
                if (obj && obj.type === "image" && !obj.isVariationGraphic && !obj.is_fixed) {
                    count++;
                }
            });
        });
        return count;
    }
    function getExtraIconPricing() {
        const currentVar = typeof getCurrentVariation === "function" ? getCurrentVariation() : null;
        const freeLimit = currentVar && currentVar.extra_icon_free_limit !== undefined
            ? Math.max(0, Number(currentVar.extra_icon_free_limit) || 0)
            : (HN_WIZARD.extraIconFreeLimit !== undefined ? Math.max(0, Number(HN_WIZARD.extraIconFreeLimit) || 0) : 2);
        const unitPrice = currentVar && currentVar.extra_icon_price !== undefined
            ? Math.max(0, Number(currentVar.extra_icon_price) || 0)
            : (HN_WIZARD.extraIconPrice !== undefined ? Math.max(0, Number(HN_WIZARD.extraIconPrice) || 0) : 10000);
        const totalIcons = getIconObjectsCount();
        const extraCount = Math.max(0, totalIcons - freeLimit);
        const extraFee = unitPrice > 0 ? extraCount * unitPrice : 0;
        return {
            totalIcons,
            freeLimit,
            extraCount,
            unitPrice,
            extraFee
        };
    }
    function formatVnd(amount) {
        return Number(amount || 0).toLocaleString("vi-VN") + "₫";
    }
    function updateExtraIconNotice() {
        const pricing = getExtraIconPricing();
        const step3Panel = document.querySelector(".step-panel[data-step=\"3\"]");
        if (!step3Panel) {
            return;
        }
        let noticeEl = document.getElementById("hn-extra-icon-notice");
        if (!noticeEl) {
            noticeEl = document.createElement("div");
            noticeEl.id = "hn-extra-icon-notice";
            noticeEl.style.cssText = "margin:8px 0 4px;padding:8px 12px;border-radius:8px;font-size:13px;line-height:1.4;display:none;";
            const stepButtonsList = step3Panel.querySelectorAll(".step-buttons");
            const stepButtons = stepButtonsList.length ? stepButtonsList[stepButtonsList.length - 1] : null;
            if (stepButtons && stepButtons.parentNode) {
                stepButtons.parentNode.insertBefore(noticeEl, stepButtons);
            } else {
                step3Panel.appendChild(noticeEl);
            }
        }
        if (pricing.unitPrice <= 0 || pricing.totalIcons <= 0) {
            noticeEl.style.display = "none";
            return;
        }
        noticeEl.style.display = "block";
        if (pricing.extraCount > 0) {
            noticeEl.style.background = "#fff4e5";
            noticeEl.style.border = "1px solid #f5c27a";
            noticeEl.style.color = "#7a4100";
            noticeEl.innerHTML = "Đã chọn <strong>" + pricing.totalIcons + "</strong> icon — Phụ thu thêm <strong>" + pricing.extraCount + "</strong> icon: <strong>+" + formatVnd(pricing.extraFee) + "</strong> <span style=\"opacity:.85\">(" + formatVnd(pricing.unitPrice) + "/icon từ icon thứ " + (pricing.freeLimit + 1) + ")</span>";
        } else {
            noticeEl.style.background = "#f5f5f5";
            noticeEl.style.border = "1px solid #e0e0e0";
            noticeEl.style.color = "#555";
            noticeEl.innerHTML = "Đã chọn <strong>" + pricing.totalIcons + "/" + pricing.freeLimit + "</strong> icon miễn phí <span style=\"opacity:.85\">(từ icon thứ " + (pricing.freeLimit + 1) + ": +" + formatVnd(pricing.unitPrice) + "/icon)</span>";
        }
    }
    function confirmExtraIconPopup(nextIndex, unitPrice, totalExtraAfter, freeLimit) {
        return new Promise(resolve => {
            let overlay = document.getElementById("hn-extra-icon-modal-overlay");
            if (overlay) {
                overlay.remove();
            }
            overlay = document.createElement("div");
            overlay.id = "hn-extra-icon-modal-overlay";
            overlay.style.cssText = "position:fixed;inset:0;background:rgba(0,0,0,0.55);z-index:999999;display:flex;align-items:center;justify-content:center;padding:16px;";

            const box = document.createElement("div");
            box.style.cssText = "background:#fff;border-radius:14px;max-width:400px;width:100%;padding:22px 20px;box-shadow:0 12px 32px rgba(0,0,0,0.22);text-align:center;font-family:inherit;color:#2c1e16;";

            const title = document.createElement("div");
            title.style.cssText = "font-size:17px;font-weight:700;margin-bottom:10px;color:#452a15;";
            title.textContent = "Thông báo phụ thu thêm icon";

            const desc = document.createElement("p");
            desc.style.cssText = "font-size:14px;line-height:1.5;margin:0 0 18px;color:#4a3b32;";
            desc.innerHTML = "Sản phẩm miễn phí <strong>" + freeLimit + "</strong> icon đầu tiên.<br>Khi thêm <strong>icon thứ " + nextIndex + "</strong>, phụ thu thêm <strong>+" + formatVnd(unitPrice) + "</strong>/icon" + (nextIndex > freeLimit + 1 ? " (tổng phụ thu: <strong>+" + formatVnd(totalExtraAfter) + "</strong>)" : "") + ".<br>Bạn có đồng ý thêm không?";

            const actions = document.createElement("div");
            actions.style.cssText = "display:flex;gap:10px;justify-content:center;";

            const btnDecline = document.createElement("button");
            btnDecline.type = "button";
            btnDecline.textContent = "Từ chối";
            btnDecline.style.cssText = "flex:1;padding:10px 16px;border-radius:8px;border:1px solid #c5b8b0;background:#f5f3f1;color:#452a15;font-weight:600;font-size:14px;cursor:pointer;";

            const btnAccept = document.createElement("button");
            btnAccept.type = "button";
            btnAccept.textContent = "Đồng ý";
            btnAccept.style.cssText = "flex:1;padding:10px 16px;border-radius:8px;border:none;background:#452a15;color:#fff;font-weight:600;font-size:14px;cursor:pointer;";

            const cleanup = result => {
                overlay.remove();
                resolve(result);
            };
            btnDecline.addEventListener("click", () => cleanup(false));
            btnAccept.addEventListener("click", () => cleanup(true));
            overlay.addEventListener("click", ev => {
                if (ev.target === overlay) {
                    cleanup(false);
                }
            });

            actions.appendChild(btnDecline);
            actions.appendChild(btnAccept);
            box.appendChild(title);
            box.appendChild(desc);
            box.appendChild(actions);
            overlay.appendChild(box);
            document.body.appendChild(overlay);
        });
    }
    let previousVariationId = null;
    let pendingUploadSlotId = null;
    const fixedSlotsInterface = document.getElementById("fixed-slots-interface");
    const freeDesignControls = document.getElementById("free-design-controls");
    function hasDesignImage(variation) {
        if (!variation) {
            return false;
        }
        return !!variation.bg_front || !!variation.image_url || !!variation.bg_patch;
    }
    function getCurrentVariation() {
        const mapped = productAttributes.map(productAttribute => selectedAttributes[productAttribute.slug] || "");
        const joined = mapped.join("|");
        if (variationMap[joined]) {
            return variationMap[joined];
        }
        const keys = Object.keys(variationMap);
        for (let value of keys) {
            const parts = value.split("|");
            let flag = true;
            for (let num = 0; num < parts.length; num++) {
                const value2 = parts[num];
                const slug = productAttributes[num].slug;
                const value3 = selectedAttributes[slug] || "";
                if (value2 !== "" && value2 !== value3) {
                    flag = false;
                    break;
                }
            }
            if (flag) {
                return variationMap[value];
            }
        }
        return null;
    }
    function getSlotsForCurrentSide() {
        if (HN_WIZARD.designStyle === "patch") {
            return [];
        }
        const currentVariation = getCurrentVariation();
        if (!currentVariation) {
            return [];
        }
        if (currentSide === "front") {
            if (Array.isArray(currentVariation.slots_front)) {
                return currentVariation.slots_front;
            } else {
                return [];
            }
        }
        if (Array.isArray(currentVariation.slots_back)) {
            return currentVariation.slots_back;
        } else {
            return [];
        }
    }
    function recolorSvgObject(obj3, color2) {
        if (!obj3.isSvg || !obj3.svgText) {
            return;
        }
        try {
            const dOMParser = new DOMParser();
            const value = dOMParser.parseFromString(obj3.svgText, "image/svg+xml");
            const documentElement = value.documentElement;
            const els3 = documentElement.querySelectorAll("path, rect, circle, ellipse, polygon, polyline, text, g");
            els3.forEach(item => {
                const closestEl = item.closest("[id=\"dont\"]");
                if (!closestEl) {
                    if (item.getAttribute("fill") !== "none") {
                        item.setAttribute("fill", color2);
                    }
                }
            });
            const xMLSerializer = new XMLSerializer();
            const value2 = xMLSerializer.serializeToString(documentElement);
            let str = "";
            try {
                str = btoa(value2);
            } catch (err) {
                str = btoa(unescape(encodeURIComponent(value2)));
            }
            const str2 = "data:image/svg+xml;base64," + str;
            const img2 = new Image();
            img2.crossOrigin = "anonymous";
            img2.onload = () => {
                obj3.img = img2;
                obj3.color = color2;
                render();
            };
            img2.src = str2;
        } catch (err) {
            console.error("Lỗi khi xử lý SVG:", err);
        }
    }
    function applyFixedTextColor() {
        const currentVariation = getCurrentVariation();
        if (!currentVariation) {
            return;
        }
        const flag = (HN_WIZARD.designStyle === "patch" && currentVariation.fixed_text_color || "").trim();
        const sectionColors = document.querySelector(".section-colors");
        if (flag) {
            window.__SELECTED_COLOR_HEX = flag;
            if (Array.isArray(currentObjects)) {
                currentObjects.forEach(currentObject => {
                    if (currentObject.type === "text") {
                        currentObject.color = flag;
                    } else if (currentObject.type === "image" && currentObject.isSvg && HN_WIZARD.designStyle === "patch") {
                        if (currentObject.color !== flag) {
                            currentObject.color = flag;
                            recolorSvgObject(currentObject, flag);
                        }
                    }
                });
            }
            const tbColorDot = document.getElementById("tb-color-dot");
            if (tbColorDot) {
                tbColorDot.style.background = flag;
            }
            const tbIconColorDot = document.getElementById("tb-icon-color-dot");
            if (tbIconColorDot) {
                tbIconColorDot.style.background = flag;
            }
            if (sectionColors) {
                sectionColors.style.display = "none";
            }
            render();
        } else if (sectionColors) {
            sectionColors.style.display = "block";
        }
    }
    const hnSideToggleStep2 = document.getElementById("hn-side-toggle-step2");
    const hnSideToggleStep3 = document.getElementById("hn-side-toggle-step3");
    if (!hasTwoSides || HN_WIZARD.designStyle === "patch") {
        if (hnSideToggleStep2) {
            hnSideToggleStep2.style.display = "none";
        }
        if (hnSideToggleStep3) {
            hnSideToggleStep3.style.display = "none";
        }
    }
    const els = hnSideToggleStep2 ? hnSideToggleStep2.querySelectorAll(".hn-side-btn") : [];
    const els2 = hnSideToggleStep3 ? hnSideToggleStep3.querySelectorAll(".hn-side-btn") : [];
    els.forEach(item => {
        item.addEventListener("click", () => {
            const side = item.dataset.side || "front";
            if (!hasTwoSides && side === "back") {
                return;
            }
            currentSide = side;
            els.forEach(item2 => item2.classList.toggle("active", item2 === item));
            updateSelectedVariation();
        });
    });
    els2.forEach(item => {
        item.addEventListener("click", () => {
            const side = item.dataset.side || "front";
            if (!hasTwoSides && side === "back") {
                return;
            }
            switchSide(side);
            els2.forEach(item2 => item2.classList.toggle("active", item2 === item));
            const currentVariation = getCurrentVariation();
            const variationBackground = getVariationBackground(currentVariation);
            if (variationBackground) {
                loadBackgroundImage(variationBackground);
            } else {
                clearBackgroundImage();
            }
            const slotsForCurrentSide = getSlotsForCurrentSide();
            const value = Array.isArray(slotsForCurrentSide) && slotsForCurrentSide.length > 0;
            const value2 = value && slotsForCurrentSide.some(item2 => {
                const is_fixed = item2.is_fixed !== undefined ? item2.is_fixed : true;
                return !is_fixed;
            });
            applyFixedTextColor();
            if (value) {
                freeDesignControls.style.display = HN_WIZARD.designStyle === "patch" ? "block" : "none";
                fixedSlotsInterface.style.display = value2 ? "block" : "none";
                loadTemplateSlots(slotsForCurrentSide);
                hideTextToolbar();
            } else {
                freeDesignControls.style.display = "block";
                fixedSlotsInterface.style.display = "none";
                hideFixedSlotRows();
                render();
            }
        });
    });
    window.updateFixedSlotContent = function (arg, arg2) {
        const found = currentObjects.find(currentObject => String(currentObject.fixed_id) === String(arg));
        if (!found || found.type !== "text") {
            return;
        }
        const text = found.text;
        const x = found.x;
        const num = parseInt(found.max_char, 10) || 0;
        if (num > 0 && arg2.length > num) {
            arg2 = arg2.slice(0, num);
            const el = document.querySelector(".hn-form-row[data-slot-id=\"" + arg + "\"] input[type=\"text\"]");
            if (el) {
                el.value = arg2;
            }
        }
        found.text = arg2;
        const measureText2 = measureText(found);
        const num2 = parseFloat(found.fixed_x_pos);
        const diff = !isNaN(num2) ? num2 - measureText2.w / 2 : x;
        found.x = diff;
        const str = (diff - x).toFixed(3);
        const str2 = Math.abs(str) > 0.01 ? "#FF5722" : "#4CAF50";
        console.log("%c[UPDATE TEXT] Slot " + arg, "color: #2196F3; font-weight: bold;");
        console.log("   Text cũ: \"" + text + "\" → mới: \"" + arg2 + "\"");
        console.log("   Width cũ (ước tính): " + ((num2 - x) * 2).toFixed(3) + "px → mới: " + measureText2.w.toFixed(3) + "px");
        console.log("   obj.x cũ: " + x.toFixed(3) + " → mới: " + diff.toFixed(3) + " %c(Δx: " + str + "px)", "color: " + str2 + "; font-weight: bold;");
        if (Math.abs(str) > 0.5) {
            console.warn("   🚨 Lệch đáng kể (" + str + "px)!");
        }
        console.log("   ──────────────────────────────────");
        render();
    };
    window.handleFixedSlotBlur = function (arg, arg2) {
        const found = currentObjects.find(currentObject => String(currentObject.fixed_id) === String(arg) && currentObject.is_fixed && currentObject.type === "text");
        if (!found) {
            return;
        }
        let value = (arg2.value || "").trim();
        if (value === "") {
            value = "Text bạn điền ở đây";
            arg2.value = value;
        }
        updateFixedSlotContent(arg, value);
    };
    function uploadUserImage(file, meta, callback) {
        const formData = new FormData();
        formData.append("action", "hn_upload_user_image");
        formData.append("_wpnonce", uploadNonce);
        formData.append("file", file);
        if (meta && meta.slotId != null) {
            formData.append("slot_id", meta.slotId);
        }
        if (meta && meta.side) {
            formData.append("side", meta.side);
        }
        if (meta && meta.type) {
            formData.append("type", meta.type);
        }
        fetch(ajaxUrl, {
            method: "POST",
            body: formData
        }).then(res => res.json()).then(res => {
            if (res && res.success && res.url) {
                if (callback) {
                    callback(null, res.url, res);
                }
            } else if (callback) {
                callback(res && (res.msg || res.message) || "Upload thất bại", null, res);
            }
        }).catch(err => {
            if (callback) {
                callback(err.message || "Lỗi mạng", null, null);
            }
        });
    }
    window.handleImageUploadFixed = function (arg, arg2) {
        const obj = arg2.files[0];
        if (!obj) {
            return;
        }
        if (!obj.type.startsWith("image/")) {
            alert("File này không phải là ảnh. Vui lòng chọn JPG/PNG.");
            return;
        }
        const found = currentObjects.find(currentObject => currentObject.type === "image" && String(currentObject.fixed_id) === String(arg));
        if (!found) {
            console.warn("Không tìm thấy image object cho slot", arg);
            return;
        }
        const el = document.getElementById("preview-" + arg);
        const fileReader = new FileReader();
        fileReader.onload = function (e) {
            const result = e.target.result;
            found.src = result;
            found.angle = found.angle || 0;
            const img2 = new Image();
            img2.onerror = function (arg3) {
                console.error("Không load được ảnh này:", obj.name, obj.type, arg3);
                alert("Trình duyệt không đọc được ảnh này. Hãy thử lại với JPG/PNG thông thường.");
            };
            img2.onload = function () {
                found.userImg = img2;
                const w = found.w;
                const h = found.h;
                const width = img2.width;
                const height = img2.height;
                if (!width || !height) {
                    found.baseScale = 1;
                    found.scale = 1;
                    found.minScale = 1;
                    found.maxScale = 4;
                    found.pan_x = 0;
                    found.pan_y = 0;
                    render();
                    return;
                }
                const ratio = w / width;
                const ratio2 = h / height;
                const clamped = Math.max(ratio, ratio2);
                found.baseScale = clamped;
                found.scale = 1;
                found.minScale = 1;
                found.maxScale = 4;
                found.pan_x = 0;
                found.pan_y = 0;
                render();
            };
            img2.src = result;
            if (el) {
                el.src = result;
                el.style.display = "block";
            }
            const el2 = document.getElementById("btn-" + arg);
            if (el2) {
                el2.textContent = "Đổi ảnh";
            }
            uploadUserImage(obj, {
                slotId: arg,
                side: currentSide,
                type: "slot"
            }, function (arg3, arg4, arg5) {
                if (arg3 || !arg4) {
                    console.warn("Upload ảnh slot lên Media thất bại:", arg3 || arg5);
                    return;
                }
                found.uploadUrl = arg4;
            });
        };
        fileReader.readAsDataURL(obj);
    };
    const defaultTextColor = function () {
        if (window.__SELECTED_COLOR_HEX) {
            return window.__SELECTED_COLOR_HEX;
        }
        if (Array.isArray(colorTextPalette) && colorTextPalette.length > 0) {
            return colorTextPalette[0].hex || "#ffffff";
        }
        return "#ffffff";
    }();
    function deleteSelectedObject() {
        console.log("CLICK DELETE, selected =", selectedObject);
        if (!selectedObject) {
            return;
        }
        if (selectedObject.is_fixed) {
            console.log("➡ is_fixed = true, KHÔNG xoá");
            return;
        }
        const index = currentObjects.indexOf(selectedObject);
        console.log("Xóa index", index, " / tổng objects trước =", currentObjects.length);
        if (index !== -1) {
            currentObjects.splice(index, 1);
        }
        console.log("Tổng objects sau =", currentObjects.length);
        selectedObject = null;
        hideTextToolbar();
        render();
        updateExtraIconNotice();
    }
    const tbDelete = document.getElementById("tb-delete");
    if (tbDelete) {
        tbDelete.onclick = deleteSelectedObject;
    }
    function updateStep4Images() {
        if (step4FrontImg) {
            if (frontPreviewUrl) {
                step4FrontImg.src = frontPreviewUrl;
                if (step4FrontLink) {
                    step4FrontLink.href = frontFullUrl || frontPreviewUrl;
                }
            }
        }
        if (hasTwoSides && step4BackImg) {
            if (!step4BackImg.dataset.defaultSrc) {
                step4BackImg.dataset.defaultSrc = step4BackImg.src || "";
            }
            if (backPreviewUrl) {
                step4BackImg.src = backPreviewUrl;
                if (step4BackLink) {
                    step4BackLink.href = backFullUrl || backPreviewUrl;
                }
            } else if (!step4BackImg.src) {
                const backBackgroundUrl = getBackBackgroundUrl();
                if (backBackgroundUrl) {
                    step4BackImg.src = backBackgroundUrl;
                } else if (step4BackImg.dataset.defaultSrc) {
                    step4BackImg.src = step4BackImg.dataset.defaultSrc;
                }
            }
        }
        const step4PatchImg = document.getElementById("step4-patch-img");
        const step4PatchLink = document.getElementById("step4-patch-link");
        if (step4PatchImg) {
            if (patchPreviewUrl) {
                step4PatchImg.src = patchPreviewUrl;
                if (step4PatchLink) {
                    step4PatchLink.href = patchFullUrl || patchPreviewUrl;
                }
            }
        }
    }
    function openImagePickerForSelection() {
        if (!currentToolTarget) {
            return;
        }
        const obj = currentToolTarget;
        if (obj.type !== "image") {
            return;
        }
        if (obj.is_fixed && obj.fixed_id != null) {
            const value = document.getElementById("upload-input-" + obj.fixed_id);
            if (value) {
                value.click();
            }
        } else {
            const uploadInputFree = document.getElementById("upload-input-free");
            if (uploadInputFree) {
                uploadInputFree.click();
            }
        }
    }
    const tbChangeImage = document.getElementById("tb-change-image");
    if (tbChangeImage) {
        tbChangeImage.addEventListener("click", openImagePickerForSelection);
    }
    function renderFixedSlotForms(list) {
        fixedSlotsInterface.innerHTML = "";
        list.forEach(item => {
            if (item.fixed_id == null) {
                return;
            }
            const fixed_id = item.fixed_id;
            if (item.type === "text") {
                const text = item.text || "";
                const str = "\n                <div class=\"hn-form-row\" data-slot-id=\"" + fixed_id + "\" hidden>\n                    <label>Nội dung (" + fixed_id + ")</label>\n                    <input type=\"text\" value=\"" + text.replace(/"/g, "&quot;") + "\"\n                           oninput=\"updateFixedSlotContent('" + fixed_id + "', this.value)\"\n                           onblur=\"handleFixedSlotBlur('" + fixed_id + "', this)\">\n                </div>";
                fixedSlotsInterface.insertAdjacentHTML("beforeend", str);
            } else if (item.type === "image") {
                const userImg = item.userImg && item.userImg.src || "";
                const flag = !!userImg;
                const str = "\n                <div class=\"hn-form-row fixed-image-slot\" data-slot-id=\"" + fixed_id + "\" hidden>\n                    <label>Hình ảnh (" + fixed_id + ")</label>\n                    <input class=\"hn-file-ios\" type=\"file\" id=\"upload-input-" + fixed_id + "\" accept=\"image/*\"\n         \t\t\t\tonchange=\"handleImageUploadFixed('" + fixed_id + "', this)\">\n\n\t\t\t\t\t  <label class=\"upload-btn\" id=\"btn-" + fixed_id + "\" for=\"upload-input-" + fixed_id + "\">\n\t\t\t\t\t\t" + (flag ? "Đổi ảnh" : "Tải ảnh lên") + "\n\t\t\t\t\t  </label>\n                    <img id=\"preview-" + fixed_id + "\" src=\"" + userImg + "\"\n                         style=\"max-width: 60px; height: auto; margin-top: 5px; " + (flag ? "" : "display:none;") + "\">\n                </div>\n            ";
                fixedSlotsInterface.insertAdjacentHTML("beforeend", str);
            }
        });
        hideFixedSlotRows();
    }
    async function loadTemplateSlots(list) {
        if (!list || list.length === 0) {
            return;
        }
        const value = objectsBySide[currentSide];
        if (value && value.length > 0) {
            currentObjects = value;
            renderFixedSlotForms(currentObjects);
            render();
            return;
        }
        try {
            const set = new Set();
            list.forEach(item => {
                const slot_button = item.slot_button || "";
                if (String(slot_button).toLowerCase() === "text") {
                    const __SELECTED_FONT = window.__SELECTED_FONT || "Arial";
                    const value2 = fonts[__SELECTED_FONT] || __SELECTED_FONT;
                    set.add(value2);
                }
            });
            const mapped = Array.from(set).map(item => {
                return document.fonts.load("1em \"" + item + "\"");
            });
            await Promise.all(mapped);
            await new Promise(resolve => setTimeout(resolve, 50));
        } catch (err) {
            console.warn("Font loading failed, measuring with fallback:", err);
        }
        currentObjects = [];
        fixedSlotsInterface.innerHTML = "";
        list.forEach(item => {
            const num = parseFloat(item.x_pos || 0);
            const num2 = parseFloat(item.y_pos || 0);
            const num3 = parseFloat(item.max_size || 30);
            const num4 = parseInt(item.max_char || 0, 10);
            const num5 = parseFloat(item.angle || 0) || 0;
            const slot_button = item.slot_button || "";
            const str = String(slot_button).toLowerCase();
            const slot_id = item.slot_id;
            const __SELECTED_FONT = window.__SELECTED_FONT || "Arial";
            const value2 = fonts[__SELECTED_FONT] || __SELECTED_FONT;
            const is_fixed = item.is_fixed !== undefined ? item.is_fixed : true;
            if (str === "text") {
                const text_content = item.text_content || "Nội dung";
                ctx.save();
                ctx.font = num3 + "px \"" + value2 + "\"";
                const measureText2 = measureText({
                    text: text_content,
                    font: value2,
                    size: num3
                });
                ctx.restore();
                const diff = num - measureText2.w / 2;
                console.log("%c[LOAD TEMPLATE] Slot " + slot_id, "color: #4CAF50; font-weight: bold;");
                console.log("   Text: \"" + text_content + "\" | Font: " + value2);
                console.log("   Width đo được: " + measureText2.w.toFixed(3) + "px (Kỳ vọng: ~107px)");
                console.log("   obj.x tính ra: " + diff.toFixed(3));
                currentObjects.push({
                    type: "text",
                    text: text_content,
                    font: value2,
                    size: num3,
                    color: window.__SELECTED_COLOR_HEX || defaultTextColor || "#ffffff",
                    x: diff,
                    y: num2,
                    angle: num5,
                    is_fixed: is_fixed,
                    fixed_id: slot_id,
                    fixed_x_pos: num,
                    max_char: num4
                });
                const str2 = is_fixed ? "hidden" : "";
                const str3 = "\n                <div class=\"hn-form-row\" data-slot-id=\"" + slot_id + "\" " + str2 + ">\n                    <label>Nội dung (" + slot_id + ") " + (is_fixed ? "" : "[Tự do]") + "</label>\n                    <input type=\"text\" value=\"" + text_content.replace(/"/g, "&quot;") + "\"\n                           oninput=\"updateFixedSlotContent('" + slot_id + "', this.value)\"\n                           onblur=\"handleFixedSlotBlur('" + slot_id + "', this)\">\n                </div>";
                fixedSlotsInterface.insertAdjacentHTML("beforeend", str3);
            } else if (str === "image") {
                const url = item.image ? item.image.url || item.image : "";
                const obj = {
                    type: "image",
                    src: url,
                    img: null,
                    userImg: null,
                    x: num - num3 / 2,
                    y: num2 - num3 / 2,
                    w: num3,
                    h: num3,
                    is_fixed: is_fixed,
                    fixed_id: slot_id,
                    pan_x: 0,
                    pan_y: 0,
                    scale: 1,
                    angle: num5,
                    maskImg: null,
                    maskReady: false
                };
                if (url) {
                    const img2 = new Image();
                    img2.crossOrigin = "anonymous";
                    img2.onload = function () {
                        const ratio = img2.width / img2.height || 1;
                        if (ratio >= 1) {
                            obj.w = num3;
                            obj.h = num3 / ratio;
                        } else {
                            obj.h = num3;
                            obj.w = num3 * ratio;
                        }
                        obj.x = num - obj.w / 2;
                        obj.y = num2 - obj.h / 2;
                        obj.img = img2;
                        if (is_fixed) {
                            const canvasEl = document.createElement("canvas");
                            canvasEl.width = obj.w;
                            canvasEl.height = obj.h;
                            const ctx2 = canvasEl.getContext("2d");
                            ctx2.drawImage(img2, 0, 0, obj.w, obj.h);
                            const imageData = ctx2.getImageData(0, 0, obj.w, obj.h);
                            const data = imageData.data;
                            for (let num6 = 0; num6 < data.length; num6 += 4) {
                                if (data[num6 + 3] > 0) {
                                    data[num6 + 3] = 255;
                                }
                            }
                            ctx2.putImageData(imageData, 0, 0);
                            obj.maskImg = canvasEl;
                            obj.maskReady = true;
                            obj.frameImg = img2;
                        }
                        render();
                    };
                    let value3 = url;
                    if (value3 && value3.indexOf("data:") !== 0) {
                        value3 += (value3.indexOf("?") >= 0 ? "&" : "?") + "cors_cb=" + new Date().getTime();
                    }
                    img2.src = value3;
                }
                currentObjects.push(obj);
                if (is_fixed) {
                    const str2 = "\n                    <div class=\"hn-form-row fixed-image-slot\" data-slot-id=\"" + slot_id + "\" hidden>\n                        <label>Hình ảnh (" + slot_id + ")</label>\n                        <input class=\"hn-file-ios\" type=\"file\" id=\"upload-input-" + slot_id + "\" accept=\"image/*\"\n                               onchange=\"handleImageUploadFixed('" + slot_id + "', this)\">\n                        <label class=\"upload-btn\" id=\"btn-" + slot_id + "\" for=\"upload-input-" + slot_id + "\">Tải ảnh lên</label>\n                        <img id=\"preview-" + slot_id + "\" src=\"\" style=\"max-width: 60px; height: auto; margin-top: 5px; display:none;\">\n                    </div>";
                    fixedSlotsInterface.insertAdjacentHTML("beforeend", str2);
                }
            }
        });
        objectsBySide[currentSide] = currentObjects;
        hideFixedSlotRows();
        render();
    }
    var swiper = new Swiper(".main-product-slider", {
        spaceBetween: 10,
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev"
        },
        pagination: {
            el: ".swiper-pagination",
            clickable: true
        }
    });
    const thumbList = document.querySelectorAll("#product-gallery .thumb");
    const img = document.querySelector("#product-gallery .product-gallery-main img");
    if (thumbList.length > 0 && img) {
        thumbList.forEach(item => {
            item.addEventListener("click", function () {
                thumbList.forEach(item2 => item2.classList.remove("active"));
                this.classList.add("active");
                img.src = this.dataset.fullSrc;
            });
        });
    }
    const hnStepList = document.querySelectorAll(".hn-step");
    const hnProgressBar = document.getElementById("hn-progress-bar");
    function updateProgress(step) {
        hnStepList.forEach(item => item.classList.remove("active"));
        const el = document.querySelector(".hn-step[data-step=\"" + step + "\"]");
        if (el) {
            el.classList.add("active");
        }
        const obj = {
            1: 5,
            2: 35,
            3: 70,
            4: 100
        };
        if (hnProgressBar) {
            hnProgressBar.style.width = (obj[step] || 0) + "%";
        }
    }
    window.__SELECTED_FONT = function () {
        if (defaultFont && fonts[defaultFont]) {
            return defaultFont;
        }
        const value = Object.keys(fonts)[0];
        if (value && fonts[value]) {
            return value;
        }
        return "Arial";
    }();
    window.__SELECTED_COLOR_HEX = function () {
        const handler = arg => {
            if (!colorTextPalette || colorTextPalette.length === 0) {
                return null;
            }
            const found = colorTextPalette.find(item => item.slug === arg);
            if (found) {
                return found.hex;
            } else {
                return null;
            }
        };
        const handler2 = () => {
            if (!colorTextPalette || colorTextPalette.length === 0) {
                return "#ffffff";
            }
            return colorTextPalette[0].hex || "#ffffff";
        };
        const specialColorSlugs = HN_WIZARD.specialColorSlugs || ["nhu-trang-guong", "trang"];
        const value = specialColorSlugs[0];
        const value2 = specialColorSlugs[1];
        const handler3 = value ? handler(value) : null;
        const handler4 = value2 ? handler(value2) : null;
        if (window.HN_HAS_VANILLA_COLOR) {
            if (handler3) {
                return handler3;
            }
            if (handler4) {
                return handler4;
            }
            return handler2();
        } else {
            if (handler4) {
                return handler4;
            }
            return handler2();
        }
    }();
    const colors = document.getElementById("colors");
    const sizes = document.getElementById("sizes");
    let selectedAttributes = {};
    const step1VariantImg = document.getElementById("step1-variant-img");
    function getVariationBackground(variation) {
        if (!variation) {
            return "";
        }
        if (currentSide === "front") {
            return variation.bg_front || variation.image_url || "";
        } else {
            return variation.bg_back || variation.bg_front || variation.image_url || "";
        }
    }
    function updateSelectedVariation() {
        const mapped = productAttributes.map(productAttribute => selectedAttributes[productAttribute.slug] || "");
        const joined = mapped.join("|");
        const value = variationMap[joined];
        if (value && value.id) {
            if (previousVariationId !== null && previousVariationId !== value.id) {
                objectsBySide.front = [];
                objectsBySide.back = [];
                if (typeof currentObjects !== "undefined") {
                    currentObjects = [];
                }
                frontPreviewUrl = "";
                backPreviewUrl = "";
            }
            previousVariationId = value.id;
            selectedVariationId = value.id;
            lastSelectedAttributes = Object.assign({}, selectedAttributes);
            updateExtraIconNotice();
            if (HN_WIZARD.designStyle === "patch") {
                renderVariationGraphics(value.graphics || []);
            } else {
                renderVariationGraphics([]);
            }
        }
        if (step1VariantImg) {
            if (value) {
                step1VariantImg.src = value.image_url || getVariationBackground(value) || "";
            } else {
                step1VariantImg.src = "";
            }
        }
        const step2PriceDisplay = document.getElementById("step2-price-display");
        if (step2PriceDisplay) {
            step2PriceDisplay.innerHTML = value && value.price_html ? "Giá sản phẩm: " + value.price_html : "";
        }
    }
    function selectDefaultAttributes() {
        let found = Object.values(variationMap).find(value => value.is_in_stock !== false && hasDesignImage(value));
        if (!found) {
            found = Object.values(variationMap).find(value => hasDesignImage(value));
        }
        if (!found) {
            found = Object.values(variationMap)[0];
        }
        productAttributes.forEach(productAttribute => {
            const slug = productAttribute.slug;
            let str = "";
            if (found && found.attributes && found.attributes[slug]) {
                str = found.attributes[slug];
            }
            if (!str) {
                const found2 = Object.values(variationMap).find(value => value.attributes && value.attributes[slug]);
                if (found2) {
                    str = found2.attributes[slug];
                }
            }
            if (!str) {
                const filtered = [...new Set(Object.values(variationMap).map(value => value.attributes ? value.attributes[slug] : ""))].filter(Boolean);
                if (filtered.length > 0) {
                    str = filtered[0];
                }
            }
            selectedAttributes[slug] = str;
        });
    }
    function renderAttributeOptions() {
        const genderSlug = HN_WIZARD.genderSlug || "pa_gioi-tinh";
        const genderModes = HN_WIZARD.genderModes || [{
            key: "doi",
            label: "Đôi nam nữ",
            group: "Đôi nam nữ",
            slugs: ["pa_doi-size-nam", "pa_doi-size-nu"]
        }, {
            key: "nam",
            label: "Nam",
            group: "Đơn",
            slugs: ["pa_don-size-nam"]
        }, {
            key: "nu",
            label: "Nữ",
            group: "Đơn",
            slugs: ["pa_don-size-nu"]
        }];
        const lastChild = document.querySelector(".step-panel[data-step=\"2\"] .hn-two-col > div:last-child");
        const values = Object.values(variationMap);
        const flag = productAttributes.some(productAttribute => productAttribute.slug === genderSlug);
        if (flag) {
            productAttributes.forEach(productAttribute => {
                const el = document.getElementById("options-" + productAttribute.slug)?.closest(".hn-card");
                if (el) {
                    el.style.display = "none";
                }
            });
            let genderGroupWrapper = document.getElementById("gender-group-wrapper");
            if (!genderGroupWrapper) {
                genderGroupWrapper = document.createElement("div");
                genderGroupWrapper.id = "gender-group-wrapper";
                lastChild.prepend(genderGroupWrapper);
            }
            genderGroupWrapper.innerHTML = "";
            const divEl = document.createElement("div");
            divEl.className = "hn-card";
            divEl.style.border = "2px solid var(--primary)";
            divEl.style.marginBottom = "20px";
            genderGroupWrapper.appendChild(divEl);
            const divEl2 = document.createElement("div");
            divEl2.className = "hn-section-title ";
            divEl2.style.fontSize = "15px";
            divEl2.textContent = "Loại";
            divEl.appendChild(divEl2);
            const divEl3 = document.createElement("div");
            divEl3.className = "options-grid ";
            divEl3.style.marginBottom = "15px";
            divEl.appendChild(divEl3);
            const __gender_mode = selectedAttributes.__gender_mode || "doi";
            genderModes.forEach(genderMode => {
                const divEl5 = document.createElement("div");
                divEl5.className = "opt" + (__gender_mode === genderMode.key ? " selected" : "");
                divEl5.textContent = genderMode.label;
                divEl5.onclick = () => {
                    selectedAttributes = {
                        __gender_mode: genderMode.key,
                        [genderSlug]: genderMode.group
                    };
                    const found2 = values.find(value => value.attributes[genderSlug] === genderMode.group && hasDesignImage(value));
                    if (found2) {
                        genderMode.slugs.forEach(slug => {
                            selectedAttributes[slug] = found2.attributes[slug];
                        });
                    }
                    renderAttributeOptions();
                };
                divEl3.appendChild(divEl5);
            });
            const found = genderModes.find(genderMode => genderMode.key === __gender_mode) || genderModes[0];
            const divEl4 = document.createElement("div");
            divEl4.className = "hn-card";
            divEl4.style.border = "2px solid var(--primary)";
            genderGroupWrapper.appendChild(divEl4);
            found.slugs.forEach((slug, index) => {
                const found2 = productAttributes.find(productAttribute => productAttribute.slug === slug);
                if (!found2) {
                    return;
                }
                const divEl5 = document.createElement("div");
                divEl5.className = "hn-section-title";
                divEl5.style.fontSize = "13px";
                divEl5.textContent = found2.name;
                divEl4.appendChild(divEl5);
                const divEl6 = document.createElement("div");
                divEl6.className = "options-grid";
                divEl4.appendChild(divEl6);
                const list = [...new Set(values.filter(value => value.attributes[genderSlug] === found.group).map(item => item.attributes[slug]).filter(Boolean))];
                list.forEach(item => {
                    let flag2 = values.some(value => {
                        if (value.attributes[genderSlug] !== found.group) {
                            return false;
                        }
                        if (value.attributes[slug] !== item) {
                            return false;
                        }
                        if (value.is_in_stock === false) {
                            return false;
                        }
                        if (!hasDesignImage(value)) {
                            return false;
                        }
                        let flag3 = true;
                        for (let num = 0; num < index; num++) {
                            const value2 = found.slugs[num];
                            if (value.attributes[value2] !== selectedAttributes[value2]) {
                                flag3 = false;
                                break;
                            }
                        }
                        return flag3;
                    });
                    const divEl7 = document.createElement("div");
                    divEl7.className = "opt" + (selectedAttributes[slug] === item ? " selected" : "") + (!flag2 ? " hn-disabled" : "");
                    divEl7.textContent = item;
                    if (!flag2) {
                        divEl7.style.cursor = "not-allowed";
                    }
                    divEl7.onclick = () => {
                        if (!flag2) {
                            return;
                        }
                        selectedAttributes[genderSlug] = found.group;
                        selectedAttributes[slug] = item;
                        const found3 = values.find(value => {
                            if (value.attributes[genderSlug] !== found.group) {
                                return false;
                            }
                            if (!hasDesignImage(value)) {
                                return false;
                            }
                            let flag3 = true;
                            for (let num = 0; num <= index; num++) {
                                if (value.attributes[found.slugs[num]] !== selectedAttributes[found.slugs[num]]) {
                                    flag3 = false;
                                    break;
                                }
                            }
                            return flag3;
                        });
                        if (found3) {
                            for (let sum = index + 1; sum < found.slugs.length; sum++) {
                                selectedAttributes[found.slugs[sum]] = found3.attributes[found.slugs[sum]];
                            }
                        }
                        renderAttributeOptions();
                    };
                    divEl6.appendChild(divEl7);
                });
            });
        } else {
            productAttributes.forEach((productAttribute, index) => {
                const el = document.getElementById("options-" + productAttribute.slug);
                if (!el) {
                    return;
                }
                const closestEl = el.closest(".hn-card");
                if (closestEl) {
                    closestEl.style.display = "block";
                }
                const filtered = [...new Set(values.map(value => value.attributes[productAttribute.slug]))].filter(Boolean);
                el.innerHTML = "";
                filtered.forEach(item => {
                    let flag2 = values.some(value => {
                        if (value.attributes[productAttribute.slug] !== item) {
                            return false;
                        }
                        if (value.is_in_stock === false) {
                            return false;
                        }
                        if (!hasDesignImage(value)) {
                            return false;
                        }
                        let flag3 = true;
                        for (let num = 0; num < index; num++) {
                            const slug = productAttributes[num].slug;
                            if (value.attributes[slug] !== selectedAttributes[slug]) {
                                flag3 = false;
                                break;
                            }
                        }
                        return flag3;
                    });
                    const divEl = document.createElement("div");
                    divEl.className = "opt" + (selectedAttributes[productAttribute.slug] === item ? " selected" : "") + (!flag2 ? " hn-disabled" : "");
                    divEl.textContent = item;
                    if (!flag2) {
                        divEl.style.cursor = "not-allowed";
                    }
                    divEl.onclick = () => {
                        if (!flag2) {
                            return;
                        }
                        selectedAttributes[productAttribute.slug] = item;
                        const found = values.find(value => {
                            if (!hasDesignImage(value)) {
                                return false;
                            }
                            let flag3 = true;
                            for (let num = 0; num <= index; num++) {
                                if (value.attributes[productAttributes[num].slug] !== selectedAttributes[productAttributes[num].slug]) {
                                    flag3 = false;
                                    break;
                                }
                            }
                            return flag3;
                        });
                        if (found) {
                            for (let sum = index + 1; sum < productAttributes.length; sum++) {
                                selectedAttributes[productAttributes[sum].slug] = found.attributes[productAttributes[sum].slug];
                            }
                        }
                        renderAttributeOptions();
                    };
                    el.appendChild(divEl);
                });
            });
        }
        updateSelectedVariation();
    }
    selectDefaultAttributes();
    renderAttributeOptions();
    function goToStep(step) {
        currentStep = step;
        document.querySelectorAll(".step-panel").forEach(item => item.classList.remove("active"));
        const el = document.querySelector(".step-panel[data-step=\"" + step + "\"]");
        if (el) {
            el.classList.add("active");
        }
        updateProgress(step);
        if (step === 3) {
            resizeCanvas();
            applyViewTransform();
            const currentVariation = getCurrentVariation();
            let variationBackground = getVariationBackground(currentVariation);
            if (HN_WIZARD.designStyle === "patch") {
                variationBackground = currentVariation.bg_patch || variationBackground;
            }
            if (variationBackground) {
                loadBackgroundImage(variationBackground);
            } else {
                clearBackgroundImage();
            }
            const slotsForCurrentSide = getSlotsForCurrentSide();
            const value = Array.isArray(slotsForCurrentSide) && slotsForCurrentSide.length > 0;
            const value2 = value && slotsForCurrentSide.some(item => {
                const is_fixed = item.is_fixed !== undefined ? item.is_fixed : true;
                return !is_fixed;
            });
            applyFixedTextColor();
            if (value) {
                freeDesignControls.style.display = HN_WIZARD.designStyle === "patch" ? "block" : "none";
                fixedSlotsInterface.style.display = value2 ? "block" : "none";
                loadTemplateSlots(slotsForCurrentSide);
                hideTextToolbar();
            } else {
                freeDesignControls.style.display = "block";
                fixedSlotsInterface.style.display = "none";
            }
        }
    }
    document.querySelectorAll(".next-step").forEach(item => {
        item.onclick = () => {
            const num = parseInt(item.dataset.next);
            if (num === 3) {
                const currentVariation = getCurrentVariation();
                if (!currentVariation || !hasDesignImage(currentVariation)) {
                    alert("Biến thể đang chọn chưa được cấu hình ảnh thiết kế hoặc bị lỗi. Vui lòng chọn biến thể khác.");
                    return;
                }
                if (currentVariation.is_in_stock === false) {
                    alert("Biến thể đang chọn hiện đã hết hàng. Vui lòng chọn biến thể khác.");
                    return;
                }
            }
            goToStep(num);
        };
    });
    document.querySelectorAll(".back-step").forEach(item => item.onclick = () => goToStep(parseInt(item.dataset.back)));
    const productCanvas = document.getElementById("product-canvas");
    const ctx = productCanvas.getContext("2d");
    const canvasWrapper = document.getElementById("canvas-wrapper");
    const adjustRuleText = (HN_WIZARD.adjustRuleText || "").trim();
    const hnAdjustRule = document.getElementById("hn-adjust-rule");
    if (hnAdjustRule) {
        const adjustRuleText2 = (HN_WIZARD.adjustRuleText || "").trim();
        if (adjustRuleText2) {
            hnAdjustRule.textContent = adjustRuleText2;
            hnAdjustRule.hidden = false;
        } else {
            hnAdjustRule.hidden = true;
        }
    }
    let viewState = {
        scale: 1,
        min: 1,
        max: 3,
        tx: 0,
        ty: 0
    };
    let redrawFrameId = 0;
    function scheduleRedraw() {
        if (redrawFrameId) {
            cancelAnimationFrame(redrawFrameId);
        }
        redrawFrameId = requestAnimationFrame(() => {
            redrawFrameId = 0;
            resizeCanvas();
            render();
        });
    }
    function zoomViewAt(cx, cy, newScale) {
        const scale = viewState.scale;
        newScale = Math.max(viewState.min, Math.min(viewState.max, newScale));
        const ratio = (cx - viewState.tx) / scale;
        const ratio2 = (cy - viewState.ty) / scale;
        viewState.scale = newScale;
        viewState.tx = cx - ratio * newScale;
        viewState.ty = cy - ratio2 * newScale;
        clampViewPan();
        applyViewTransform();
        scheduleRedraw();
    }
    function clampViewPan() {
        const rect = canvasWrapper.getBoundingClientRect();
        const num = parseFloat(productCanvas.style.width) || productCanvas.getBoundingClientRect().width / viewState.scale;
        const num2 = parseFloat(productCanvas.style.height) || productCanvas.getBoundingClientRect().height / viewState.scale;
        const product = num * viewState.scale;
        const product2 = num2 * viewState.scale;
        const clamped = Math.min(0, rect.width - product);
        const clamped2 = Math.min(0, rect.height - product2);
        const num3 = 0;
        const num4 = 0;
        viewState.tx = Math.max(clamped, Math.min(num3, viewState.tx));
        viewState.ty = Math.max(clamped2, Math.min(num4, viewState.ty));
    }
    function applyViewTransform() {
        productCanvas.style.transformOrigin = "0 0";
        productCanvas.style.transform = "translate(" + viewState.tx + "px, " + viewState.ty + "px) scale(" + viewState.scale + ")";
        const canvasDebug = document.getElementById("canvas-debug");
        if (canvasDebug) {
            canvasDebug.textContent = "VIEW scale=" + viewState.scale.toFixed(3) + "\n" + ("canvas css=" + productCanvas.style.width + " x " + productCanvas.style.height + "\n") + ("canvas px=" + productCanvas.width + " x " + productCanvas.height);
        }
    }
    let viewPinchState = {
        active: false,
        startDist: 0,
        startScale: 1
    };
    let viewPanState = {
        active: false,
        startCx: 0,
        startCy: 0,
        startTx: 0,
        startTy: 0
    };
    const panThreshold = 6;
    let exportScale = 1;
    const textToolbar = document.getElementById("text-toolbar");
    const tbFontTrigger = document.getElementById("tb-font-trigger");
    const tbColorTrigger = document.getElementById("tb-color-trigger");
    const tbFontPopover = document.getElementById("tb-font-popover");
    const tbColorPopover = document.getElementById("tb-color-popover");
    const tbFontGrid = document.getElementById("tb-font-grid");
    const tbColorGrid = document.getElementById("tb-color-grid");
    function isVisible(el3) {
        return el3 && !el3.hasAttribute("hidden");
    }
    function showElement(el3) {
        if (el3) {
            el3.removeAttribute("hidden");
        }
    }
    function hideElement(el) {
        if (el) {
            el.setAttribute("hidden", "");
        }
    }
    function closeAllPopovers() {
        hideElement(tbFontPopover);
        hideElement(tbColorPopover);
        hideElement(tbIconColorPopover);
    }
    function positionPopover(trigger, popover) {
        const rect = document.getElementById("text-toolbar").getBoundingClientRect();
        const canvasWrapper2 = document.getElementById("canvas-wrapper");
        const rect2 = canvasWrapper2.getBoundingClientRect();
        const rect3 = trigger.getBoundingClientRect();
        const clamped = Math.max(240, Math.min(rect2.width, window.innerWidth) - 16);
        const clamped2 = Math.min(popover.offsetWidth || clamped, clamped);
        popover.style.width = clamped2 + "px";
        const diff = rect2.bottom - rect3.bottom - 8;
        const sum = rect3.bottom - rect.top + 6;
        popover.style.maxHeight = Math.min(diff, 400) + "px";
        let diff2 = rect3.left - rect2.left;
        diff2 = Math.min(diff2, rect2.width - clamped2 - 8);
        diff2 = Math.max(8, diff2);
        const diff3 = rect2.left - rect.left;
        popover.style.left = diff2 + diff3 + "px";
        popover.style.top = sum + "px";
    }
    function togglePopover(popover, trigger) {
        if (popover === tbFontPopover) {
            hideElement(tbColorPopover);
            hideElement(tbIconColorPopover);
        }
        if (popover === tbColorPopover) {
            hideElement(tbFontPopover);
            hideElement(tbIconColorPopover);
        }
        if (popover === tbIconColorPopover) {
            hideElement(tbFontPopover);
            hideElement(tbColorPopover);
        }
        if (isVisible(popover)) {
            hideElement(popover);
        } else {
            showElement(popover);
            positionPopover(trigger, popover);
        }
    }
    function getObjectBounds(obj) {
        if (obj.type === "image") {
            return {
                x: obj.x,
                y: obj.y,
                w: obj.w,
                h: obj.h
            };
        }
        ctx.save();
        ctx.font = obj.size + "px " + obj.font;
        const metrics = ctx.measureText(obj.text);
        const width = metrics.width;
        const sum = metrics.actualBoundingBoxAscent + metrics.actualBoundingBoxDescent;
        ctx.restore();
        return {
            x: obj.x,
            y: obj.y,
            w: width,
            h: sum
        };
    }
    tbFontTrigger?.addEventListener("click", () => togglePopover(tbFontPopover, tbFontTrigger));
    tbColorTrigger?.addEventListener("click", () => togglePopover(tbColorPopover, tbColorTrigger));
    document.addEventListener("click", e => {
        const textToolbar2 = document.getElementById("text-toolbar");
        if ((isVisible(tbFontPopover) || isVisible(tbColorPopover) || isVisible(tbIconColorPopover)) && !textToolbar2.contains(e.target) && !tbFontPopover.contains(e.target) && !tbColorPopover.contains(e.target) && !tbIconColorPopover.contains(e.target)) {
            closeAllPopovers();
        }
    });
    document.addEventListener("keydown", e => {
        if (e.key === "Escape") {
            closeAllPopovers();
        }
        const target = e.target;
        const tagName = target.tagName;
        const flag = tagName === "INPUT" || tagName === "TEXTAREA" || target.isContentEditable;
        if (flag) {
            return;
        }
        if (!selectedObject) {
            return;
        }
        if (e.key === "Delete" || e.key === "Backspace") {
            if (selectedObject.is_fixed) {
                e.preventDefault();
                return;
            }
            const index = currentObjects.indexOf(selectedObject);
            if (index !== -1) {
                currentObjects.splice(index, 1);
            }
            selectedObject = null;
            hideTextToolbar();
            render();
            updateExtraIconNotice();
            e.preventDefault();
        }
    });
    window.addEventListener("resize", () => {
        if (isVisible(tbFontPopover)) {
            positionPopover(tbFontTrigger, tbFontPopover);
        }
        if (isVisible(tbColorPopover)) {
            positionPopover(tbColorTrigger, tbColorPopover);
        }
        const tbIconColorTrigger2 = document.getElementById("tb-icon-color-trigger");
        const tbIconColorPopover2 = document.getElementById("tb-icon-color-popover");
        if (tbIconColorTrigger2 && tbIconColorPopover2 && isVisible(tbIconColorPopover2)) {
            positionPopover(tbIconColorTrigger2, tbIconColorPopover2);
        }
    });
    const isMobile = window.matchMedia("(max-width: 768px)").matches;
    const handleSize = isMobile ? 14 : 15;
    const hitPadding = isMobile ? 12 : 5;
    const minObjectSize = 20;
    let backgroundImage = null;
    let dragState = {};
    let selectedObject = null;
    let interactionMode = null;
    let editingTextObject = null;
    let isExporting = false;
    currentObjects = objectsBySide[currentSide];
    const snapThreshold = 5;
    let snapGuides = {
        x: false,
        y: false
    };
    function resizeCanvas() {
        const productCanvas2 = document.getElementById("product-canvas");
        const canvasWrapper2 = document.getElementById("canvas-wrapper");
        if (!canvasWrapper2) {
            return false;
        }
        const ctx2 = productCanvas2.getContext("2d");
        const width = canvasWrapper2.getBoundingClientRect().width || 520;
        const currentVariation = getCurrentVariation();
        let num = 1;
        if (HN_WIZARD.designStyle === "patch") {
            const num2 = parseFloat(HN_WIZARD.patchRatioW) || 0;
            const num3 = parseFloat(HN_WIZARD.patchRatioH) || 0;
            if (num2 > 0 && num3 > 0) {
                num = num2 / num3;
            } else if (backgroundImage && backgroundImage.width > 0 && backgroundImage.height > 0) {
                if (currentVariation && (!currentVariation.bg_patch || currentVariation.bg_patch === currentVariation.bg_front || currentVariation.bg_patch === currentVariation.image_url)) {
                    const num4 = parseFloat(HN_WIZARD.patchW) || 0;
                    const num5 = parseFloat(HN_WIZARD.patchH) || 0;
                    if (num4 > 0 && num5 > 0) {
                        num = num4 / num5 * (backgroundImage.width / backgroundImage.height);
                    } else {
                        num = backgroundImage.width / backgroundImage.height;
                    }
                } else {
                    num = backgroundImage.width / backgroundImage.height;
                }
            } else {
                const num4 = parseFloat(HN_WIZARD.patchW) || 0;
                const num5 = parseFloat(HN_WIZARD.patchH) || 0;
                if (num4 > 0 && num5 > 0) {
                    num = num4 / num5;
                }
            }
        } else if (backgroundImage && backgroundImage.width > 0 && backgroundImage.height > 0) {
            num = backgroundImage.width / backgroundImage.height;
        }
        const rounded = Math.round(width / num);
        const devicePixelRatio = window.devicePixelRatio || 1;
        const clamped = Math.max(1, Math.min(2.5, viewState?.scale || 1));
        const product = devicePixelRatio * clamped * (exportScale || 1);
        const rounded2 = Math.round(width * product);
        const rounded3 = Math.round(rounded * product);
        const flag = productCanvas2.width !== rounded2 || productCanvas2.height !== rounded3;
        if (flag) {
            productCanvas2.width = rounded2;
            productCanvas2.height = rounded3;
            ctx2.setTransform(product, 0, 0, product, 0, 0);
        }
        const width2 = canvasWrapper2.getBoundingClientRect().width;
        const clamped2 = Math.min(width2, width);
        const rounded4 = Math.round(clamped2 / num);
        if (HN_WIZARD.designStyle === "patch" && HN_WIZARD.patchBorderRadius > 0) {
            productCanvas2.style.borderRadius = HN_WIZARD.patchBorderRadius + "px";
        } else {
            productCanvas2.style.borderRadius = "";
        }
        render();
        return flag;
    }
    function switchSide(side2) {
        if (side2 === currentSide) {
            return;
        }
        if (!hasTwoSides && side2 === "back") {
            return;
        }
        objectsBySide[currentSide] = currentObjects;
        currentSide = side2;
        currentObjects = objectsBySide[currentSide] || [];
        selectedObject = null;
        hideTextToolbar();
        hideFixedSlotRows();
        render();
    }
    function resetView() {
        viewState.scale = 1;
        viewState.tx = 0;
        viewState.ty = 0;
        clampViewPan();
        applyViewTransform();
    }
    function getCanvasPoint(e) {
        const rect = productCanvas.getBoundingClientRect();
        const devicePixelRatio = window.devicePixelRatio || 1;
        const clamped = Math.max(1, Math.min(2.5, viewState?.scale || 1));
        const product = devicePixelRatio * clamped;
        const ratio = rect.width / viewState.scale;
        const ratio2 = rect.height / viewState.scale;
        const ratio3 = productCanvas.width / product;
        const ratio4 = productCanvas.height / product;
        const ratio5 = ratio3 / ratio;
        const ratio6 = ratio4 / ratio2;
        const ratio7 = (e.clientX - rect.left) / viewState.scale;
        const ratio8 = (e.clientY - rect.top) / viewState.scale;
        return {
            x: ratio7 * ratio5,
            y: ratio8 * ratio6
        };
    }
    window.addEventListener("resize", () => {
        resizeCanvas();
        render();
        if (selectedObject && selectedObject.type === "text") {
            showTextToolbar(selectedObject);
        } else {
            hideTextToolbar();
        }
    });
    function loadBackgroundImage(url2, callback) {
        backgroundImage = new Image();
        backgroundImage.crossOrigin = "anonymous";
        backgroundImage.onload = function () {
            resizeCanvas();
            if (typeof callback === "function") {
                callback();
            }
        };
        backgroundImage.onerror = function () {
            console.error("Failed to load background image (CORS or Network issue): " + url2);
            resizeCanvas();
            if (typeof callback === "function") {
                callback();
            }
        };
        let value = url2;
        if (value && value.indexOf("data:") !== 0) {
            value += (value.indexOf("?") >= 0 ? "&" : "?") + "cors_cb=" + new Date().getTime();
        }
        backgroundImage.src = value;
    }
    function clearBackgroundImage() {
        backgroundImage = null;
        render();
    }
    function measureText(obj3) {
        ctx.save();
        ctx.font = obj3.size + "px " + obj3.font;
        const num = 1.2;
        let num2 = 0;
        for (let num3 = 0; num3 < obj3.text.length; num3++) {
            num2 += ctx.measureText(obj3.text[num3]).width;
            if (num3 < obj3.text.length - 1) {
                num2 += num;
            }
        }
        const metrics = ctx.measureText(obj3.text);
        const sum = metrics.actualBoundingBoxAscent + metrics.actualBoundingBoxDescent;
        ctx.restore();
        return {
            w: num2,
            h: sum
        };
    }
    function getRotatedBounds(obj) {
        const objectBounds = getObjectBounds(obj);
        if (!obj.angle) {
            return objectBounds;
        }
        const centerX = objectBounds.x + objectBounds.w / 2;
        const centerY = objectBounds.y + objectBounds.h / 2;
        const angleRad = obj.angle * Math.PI / 180;
        const cos = Math.cos(angleRad);
        const sin = Math.sin(angleRad);
        const mapped = [{
            x: objectBounds.x,
            y: objectBounds.y
        }, {
            x: objectBounds.x + objectBounds.w,
            y: objectBounds.y
        }, {
            x: objectBounds.x,
            y: objectBounds.y + objectBounds.h
        }, {
            x: objectBounds.x + objectBounds.w,
            y: objectBounds.y + objectBounds.h
        }].map(item => {
            const diff = item.x - centerX;
            const diff2 = item.y - centerY;
            return {
                x: centerX + diff * cos - diff2 * sin,
                y: centerY + diff * sin + diff2 * cos
            };
        });
        const mapped2 = mapped.map(item => item.x);
        const mapped3 = mapped.map(item => item.y);
        return {
            x: Math.min(...mapped2),
            y: Math.min(...mapped3),
            w: Math.max(...mapped2) - Math.min(...mapped2),
            h: Math.max(...mapped3) - Math.min(...mapped3)
        };
    }
    function isPointInRect(rx, ry, rw, rh, px, py, pad = 0) {
        return px >= rx - pad && px <= rx + rw + pad && py >= ry - pad && py <= ry + rh + pad;
    }
    function drawCornerHandles(obj3) {
        const ratio = handleSize / 2;
        const objectCorners = getObjectCorners(obj3);
        ctx.save();
        ctx.fillStyle = "#6c4a36";
        ctx.strokeStyle = "#fff";
        ctx.lineWidth = 2;
        objectCorners.forEach(objectCorner => {
            ctx.beginPath();
            ctx.arc(objectCorner.x, objectCorner.y, ratio, 0, Math.PI * 2);
            ctx.fill();
            ctx.stroke();
        });
        ctx.restore();
    }
    function render() {
        if (!ctx || !productCanvas) {
            return;
        }
        const devicePixelRatio = window.devicePixelRatio || 1;
        const clamped = Math.max(1, Math.min(2.5, viewState?.scale || 1));
        const product = devicePixelRatio * clamped * (exportScale || 1);
        const ratio = productCanvas.width / product;
        const ratio2 = productCanvas.height / product;
        ctx.clearRect(0, 0, ratio, ratio2);
        ctx.save();
        if (HN_WIZARD.designStyle === "patch" && HN_WIZARD.patchBorderRadius > 0) {
            const patchBorderRadius = HN_WIZARD.patchBorderRadius;
            ctx.beginPath();
            if (typeof ctx.roundRect === "function") {
                ctx.roundRect(0, 0, ratio, ratio2, patchBorderRadius);
            } else {
                ctx.moveTo(patchBorderRadius, 0);
                ctx.arcTo(ratio, 0, ratio, ratio2, patchBorderRadius);
                ctx.arcTo(ratio, ratio2, 0, ratio2, patchBorderRadius);
                ctx.arcTo(0, ratio2, 0, 0, patchBorderRadius);
                ctx.arcTo(0, 0, ratio, 0, patchBorderRadius);
                ctx.closePath();
            }
            ctx.clip();
        }
        if (!isExporting || HN_WIZARD.designStyle !== "patch") {
            if (backgroundImage && HN_WIZARD.designStyle !== "patch") {
                ctx.drawImage(backgroundImage, 0, 0, ratio, ratio2);
            } else {
                const currentVariation = getCurrentVariation();
                const patch_bg_color = currentVariation && currentVariation.patch_bg_color ? currentVariation.patch_bg_color : "#ffffff";
                ctx.fillStyle = HN_WIZARD.designStyle === "patch" ? patch_bg_color : "#ffffff";
                ctx.fillRect(0, 0, ratio, ratio2);
            }
        }
        currentObjects.forEach(currentObject => {
            ctx.save();
            if (currentObject.type === "image" && currentObject.isVariationGraphic) {
                if (currentObject.img && currentObject.img.complete) {
                    const naturalWidth = currentObject.img.naturalWidth || currentObject.img.width;
                    const naturalHeight = currentObject.img.naturalHeight || currentObject.img.height;
                    if (naturalWidth > 0 && naturalHeight > 0) {
                        const ratio3 = naturalWidth / naturalHeight;
                        const ratio4 = ratio / ratio2;
                        let product2;
                        let ratio5;
                        let ratio6;
                        let ratio7;
                        if (ratio3 > ratio4) {
                            product2 = ratio;
                            ratio5 = ratio / ratio3;
                        } else {
                            ratio5 = ratio2;
                            product2 = ratio2 * ratio3;
                        }
                        ratio6 = (ratio - product2) / 2;
                        ratio7 = (ratio2 - ratio5) / 2;
                        ctx.drawImage(currentObject.img, ratio6, ratio7, product2, ratio5);
                    } else {
                        ctx.drawImage(currentObject.img, 0, 0, ratio, ratio2);
                    }
                }
                ctx.restore();
                return;
            }
            if (currentObject.type === "image" && currentObject.is_fixed) {
                const x = currentObject.x;
                const y = currentObject.y;
                const w = currentObject.w;
                const h = currentObject.h;
                const centerX = x + w / 2;
                const centerY = y + h / 2;
                const angleRad = (currentObject.angle || 0) * Math.PI / 180;
                ctx.translate(centerX, centerY);
                ctx.rotate(angleRad);
                ctx.translate(-centerX, -centerY);
                if (!currentObject.userImg) {
                    if (currentObject.frameImg) {
                        ctx.drawImage(currentObject.frameImg, x, y, w, h);
                    }
                    if (!isExporting && !currentObject.is_fixed) {
                        const value = centerX;
                        const value2 = centerY;
                        ctx.strokeStyle = "rgba(0,0,0,0.65)";
                        ctx.lineWidth = 2;
                        ctx.beginPath();
                        ctx.moveTo(value - 7, value2);
                        ctx.lineTo(value + 7, value2);
                        ctx.moveTo(value, value2 - 7);
                        ctx.lineTo(value, value2 + 7);
                        ctx.stroke();
                    }
                    ctx.restore();
                    return;
                }
                const userImg = currentObject.userImg;
                if (!userImg || !userImg.complete) {
                    ctx.restore();
                    return;
                }
                const baseScale = currentObject.baseScale || 1;
                const scale = currentObject.scale || 1;
                const product2 = baseScale * scale;
                const product3 = userImg.width * product2;
                const product4 = userImg.height * product2;
                const sum = centerX - product3 / 2 + (currentObject.pan_x || 0);
                const sum2 = centerY - product4 / 2 + (currentObject.pan_y || 0);
                (function value() {
                    if (selectedObject !== currentObject) {
                        return;
                    }
                    if (!currentObject.userImg) {
                        return;
                    }
                    const num = 0.5;
                    const flag = product3 > w + num;
                    const flag2 = product4 > h + num;
                    if (!flag && !flag2) {
                        return;
                    }
                    ctx.save();
                    ctx.globalAlpha = 0.7;
                    ctx.drawImage(userImg, sum, sum2, product3, product4);
                    ctx.lineWidth = 1.5;
                    ctx.setLineDash([6, 5]);
                    ctx.strokeStyle = "rgba(0,0,0,0.35)";
                    ctx.strokeRect(sum, sum2, product3, product4);
                    ctx.setLineDash([]);
                    ctx.restore();
                })();
                if (!currentObject.maskImg || !currentObject.maskReady) {
                    ctx.save();
                    ctx.beginPath();
                    ctx.rect(x, y, w, h);
                    ctx.clip();
                    ctx.drawImage(userImg, sum, sum2, product3, product4);
                    ctx.restore();
                    return;
                }
                const product5 = (window.devicePixelRatio || 1) * Math.max(1, Math.min(2.5, viewState?.scale || 1)) * (exportScale || 1);
                const canvasEl = document.createElement("canvas");
                canvasEl.width = Math.max(1, Math.round(w * product5));
                canvasEl.height = Math.max(1, Math.round(h * product5));
                const ctx2 = canvasEl.getContext("2d");
                ctx2.imageSmoothingEnabled = true;
                try {
                    ctx2.imageSmoothingQuality = "high";
                } catch (err) { }
                ctx2.setTransform(product5, 0, 0, product5, 0, 0);
                const sum3 = w / 2 - product3 / 2 + (currentObject.pan_x || 0);
                const sum4 = h / 2 - product4 / 2 + (currentObject.pan_y || 0);
                ctx2.drawImage(userImg, sum3, sum4, product3, product4);
                ctx2.globalCompositeOperation = "destination-in";
                ctx2.drawImage(currentObject.maskImg, 0, 0, w, h);
                ctx2.globalCompositeOperation = "source-over";
                ctx.drawImage(canvasEl, x, y, w, h);
                ctx.restore();
                return;
            }
            if (currentObject.type === "image" && !currentObject.is_fixed) {
                if (!currentObject.img || !currentObject.img.complete) {
                    ctx.restore();
                    return;
                }
                const x = currentObject.x;
                const y = currentObject.y;
                const w = currentObject.w;
                const h = currentObject.h;
                const centerX = x + w / 2;
                const centerY = y + h / 2;
                const angleRad = (currentObject.angle || 0) * Math.PI / 180;
                ctx.translate(centerX, centerY);
                ctx.rotate(angleRad);
                ctx.translate(-centerX, -centerY);
                ctx.drawImage(currentObject.img, x, y, w, h);
                ctx.restore();
                return;
            }
            if (currentObject.type === "text") {
                ctx.font = currentObject.size + "px " + currentObject.font;
                const metrics = ctx.measureText(currentObject.text);
                const width = metrics.width;
                const sum = metrics.actualBoundingBoxAscent + metrics.actualBoundingBoxDescent;
                const centerX = currentObject.x + width / 2;
                const centerY = currentObject.y + sum / 2;
                const angleRad = (currentObject.angle || 0) * Math.PI / 180;
                ctx.translate(centerX, centerY);
                ctx.rotate(angleRad);
                ctx.translate(-centerX, -centerY);
                const color = currentObject.color || defaultTextColor;
                currentObject.color = color;
                ctx.fillStyle = color;
                ctx.textBaseline = "top";
                ctx.font = currentObject.size + "px " + currentObject.font;
                const num = 1.2;
                drawTextWithSpacing(ctx, currentObject.text, currentObject.x, currentObject.y, num);
                ctx.restore();
                return;
            }
            ctx.restore();
        });
        ctx.restore();
        if (selectedObject) {
            const obj = selectedObject;
            const rotatedBounds = getRotatedBounds(obj);
            const objectCorners = getObjectCorners(obj);
            ctx.save();
            ctx.strokeStyle = "#6c4a36";
            ctx.setLineDash([5, 3]);
            ctx.beginPath();
            ctx.moveTo(objectCorners[0].x, objectCorners[0].y);
            ctx.lineTo(objectCorners[1].x, objectCorners[1].y);
            ctx.lineTo(objectCorners[3].x, objectCorners[3].y);
            ctx.lineTo(objectCorners[2].x, objectCorners[2].y);
            ctx.closePath();
            ctx.stroke();
            ctx.setLineDash([]);
            drawCornerHandles(obj);
            if (obj.type !== "image" || !obj.is_fixed) {
                drawRotateHandle(obj);
            }
            ctx.restore();
        }
        if (snapGuides.x || snapGuides.y) {
            ctx.save();
            ctx.strokeStyle = "#fafafa";
            ctx.lineWidth = isMobile ? 2 : 1.5;
            ctx.setLineDash([6, 5]);
            if (snapGuides.x) {
                ctx.beginPath();
                ctx.moveTo(ratio / 2, 0);
                ctx.lineTo(ratio / 2, ratio2);
                ctx.stroke();
            }
            if (snapGuides.y) {
                ctx.beginPath();
                ctx.moveTo(0, ratio2 / 2);
                ctx.lineTo(ratio, ratio2 / 2);
                ctx.stroke();
            }
            ctx.restore();
        }
    }
    function findObjectAt(x2, y2) {
        for (let diff = currentObjects.length - 1; diff >= 0; diff--) {
            const value = currentObjects[diff];
            if (isPointInObject(value, x2, y2)) {
                return value;
            }
        }
        return null;
    }
    function isPointInObject(obj3, x2, y2) {
        const objectCorners = getObjectCorners(obj3);
        return isPointInPolygon({
            x: x2,
            y: y2
        }, objectCorners);
    }
    function drawRotateHandle(obj3) {
        const rotatedBounds = getRotatedBounds(obj3);
        const centerX = rotatedBounds.x + rotatedBounds.w / 2;
        const sum = rotatedBounds.y + rotatedBounds.h + 26;
        const ratio = handleSize / 2;
        ctx.save();
        ctx.beginPath();
        ctx.arc(centerX, sum, ratio, 0, Math.PI * 2);
        ctx.fillStyle = "#fff";
        ctx.fill();
        ctx.strokeStyle = "#6c4a36";
        ctx.lineWidth = 2;
        ctx.stroke();
        ctx.font = "16px system-ui";
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillStyle = "#6c4a36";
        ctx.fillText("⟲", centerX, sum + 1);
        ctx.restore();
    }
    function hitTestHandle(obj, x2, y2) {
        const objectCorners = getObjectCorners(obj);
        const mapped = objectCorners.map((objectCorner, index) => ({
            name: ["tl", "tr", "br", "bl"][index],
            x: objectCorner.x,
            y: objectCorner.y
        }));
        for (const rect of mapped) {
            if (Math.hypot(x2 - rect.x, y2 - rect.y) <= handleSize / 2 + 2) {
                return rect.name;
            }
        }
        if (obj.type !== "image" || !obj.is_fixed) {
            const rotatedBounds = getRotatedBounds(obj);
            const centerX = rotatedBounds.x + rotatedBounds.w / 2;
            const sum = rotatedBounds.y + rotatedBounds.h + 26;
            if (Math.hypot(x2 - centerX, y2 - sum) <= handleSize / 2 + 5) {
                return "rotate";
            }
        }
        return null;
    }
    function getOppositeCorner(corner) {
        return {
            tl: "br",
            tr: "bl",
            bl: "tr",
            br: "tl"
        }[corner];
    }
    function getCornerPoint(rect, corner) {
        if (corner === "tl") {
            return {
                x: rect.x,
                y: rect.y
            };
        } else if (corner === "tr") {
            return {
                x: rect.x + rect.w,
                y: rect.y
            };
        } else if (corner === "bl") {
            return {
                x: rect.x,
                y: rect.y + rect.h
            };
        } else {
            return {
                x: rect.x + rect.w,
                y: rect.y + rect.h
            };
        }
    }
    function resizeObjectByCorner(obj, corner, mouseX, mouseY) {
        const ratio = productCanvas.width / (window.devicePixelRatio || 1);
        const ratio2 = productCanvas.height / (window.devicePixelRatio || 1);
        if (obj.type === "image" && obj.is_fixed) {
            const objectBounds = getObjectBounds(obj);
            const centerX2 = objectBounds.x + objectBounds.w / 2;
            const centerY2 = objectBounds.y + objectBounds.h / 2;
            const dist3 = Math.hypot(mouseX - centerX2, mouseY - centerY2);
            const dist4 = Math.hypot(dragState.mx - centerX2, dragState.my - centerY2) || 1;
            let ratio5 = dist3 / dist4;
            let scale = dragState.scale || obj.scale || 1;
            let product = scale * ratio5;
            const minScale = obj.minScale || 0.3;
            const num = 4;
            product = Math.max(minScale, Math.min(product, num));
            obj.scale = product;
            const userImg = obj.userImg || obj.img;
            if (userImg) {
                clampImagePan(obj);
            }
            render();
            return;
        }
        let w;
        let h;
        if (obj.type === "image") {
            w = obj.w;
            h = obj.h;
        } else {
            const measureText2 = measureText(obj);
            w = measureText2.w;
            h = measureText2.h;
        }
        const centerX = obj.x + w / 2;
        const centerY = obj.y + h / 2;
        const objectCorners = getObjectCorners(obj);
        const list = ["tl", "tr", "bl", "br"];
        const index = list.indexOf(corner);
        const oppositeCorner = getOppositeCorner(corner);
        const index2 = list.indexOf(oppositeCorner);
        const value = objectCorners[index2];
        const toObjectLocalPoint2 = toObjectLocalPoint(mouseX, mouseY, obj);
        const dist = Math.hypot(w, h);
        if (dist === 0) {
            return;
        }
        const dist2 = Math.hypot(toObjectLocalPoint2.x - centerX, toObjectLocalPoint2.y - centerY);
        const ratio3 = dist / 2;
        let ratio4 = ratio3 > 0 ? dist2 / ratio3 : 1;
        ratio4 = Math.max(0.1, Math.min(3, ratio4));
        if (obj.type === "image") {
            let product = w * ratio4;
            let product2 = h * ratio4;
            const ratio5 = w / (h || 1);
            if (product < minObjectSize || product2 < minObjectSize) {
                if (ratio5 >= 1) {
                    product2 = minObjectSize;
                    product = product2 * ratio5;
                } else {
                    product = minObjectSize;
                    product2 = product / ratio5;
                }
            }
        const designBounds = getDesignAreaBounds(ratio, ratio2);
        const maxW = designBounds.active ? designBounds.w : ratio * 0.9;
        const maxH = designBounds.active ? designBounds.h : ratio2 * 0.9;
        if (product > maxW || product2 > maxH) {
            if (product > maxW) {
                product = maxW;
                product2 = product / ratio5;
            }
            if (product2 > maxH) {
                product2 = maxH;
                product = product2 * ratio5;
            }
        }
            obj.w = product;
            obj.h = product2;
            obj.x = centerX - product / 2;
            obj.y = centerY - product2 / 2;
        } else if (obj.type === "text" && dragState.font && dragState.box) {
            const toObjectLocalPoint3 = toObjectLocalPoint(mouseX, mouseY, obj);
            const centerX2 = dragState.box.x + dragState.box.w / 2;
            const centerY2 = dragState.box.y + dragState.box.h / 2;
            const dist3 = Math.hypot(toObjectLocalPoint3.x - centerX2, toObjectLocalPoint3.y - centerY2);
            const dist4 = Math.hypot(dragState.box.w, dragState.box.h);
            const ratio5 = dist4 / 2;
            const dist5 = Math.hypot(dragState.mx - centerX2, dragState.my - centerY2) || 1;
            const ratio6 = dist3 / dist5;
            let product = dragState.font * ratio6;
            product = Math.max(8, Math.min(350, Math.round(product)));
            ctx.save();
            ctx.font = product + "px " + obj.font;
            const num = 1.2;
            let num2 = 0;
            for (let num3 = 0; num3 < obj.text.length; num3++) {
                num2 += ctx.measureText(obj.text[num3]).width;
                if (num3 < obj.text.length - 1) {
                    num2 += num;
                }
            }
            const metrics = ctx.measureText(obj.text);
            const sum = metrics.actualBoundingBoxAscent + metrics.actualBoundingBoxDescent;
            ctx.restore();
            obj.size = product;
            obj.x = centerX2 - num2 / 2;
            obj.y = centerY2 - sum / 2;
        } else {
            let product = obj.size * ratio4;
            product = Math.max(8, Math.min(300, Math.round(product)));
            ctx.save();
            ctx.font = product + "px " + obj.font;
            const metrics = ctx.measureText(obj.text);
            const width = metrics.width;
            const sum = metrics.actualBoundingBoxAscent + metrics.actualBoundingBoxDescent;
            ctx.restore();
            if (width > ratio * 0.9) {
                product = Math.min(product, Math.floor(ratio * 0.9 / width * product));
            }
            ctx.save();
            ctx.font = product + "px " + obj.font;
            const metrics2 = ctx.measureText(obj.text);
            const width2 = metrics2.width;
            const sum2 = metrics2.actualBoundingBoxAscent + metrics2.actualBoundingBoxDescent;
            ctx.restore();
            obj.size = product;
            obj.x = centerX - width2 / 2;
            obj.y = centerY - sum2 / 2;
        }
        const designBounds = getDesignAreaBounds(ratio, ratio2);
        clampObjectToBounds(obj, designBounds);
        if (obj.type === "text") {
            showTextToolbar(obj);
        }
        requestAnimationFrame(render);
    }
    function getObjectCorners(obj) {
        let w;
        let h;
        if (obj.type === "image") {
            w = obj.w;
            h = obj.h;
        } else {
            const measureText2 = measureText(obj);
            w = measureText2.w;
            h = measureText2.h;
        }
        const centerX = obj.x + w / 2;
        const centerY = obj.y + h / 2;
        const angleRad = (obj.angle || 0) * Math.PI / 180;
        const cos = Math.cos(angleRad);
        const sin = Math.sin(angleRad);
        const mapped = [{
            x: obj.x,
            y: obj.y
        }, {
            x: obj.x + w,
            y: obj.y
        }, {
            x: obj.x,
            y: obj.y + h
        }, {
            x: obj.x + w,
            y: obj.y + h
        }].map(item => {
            const diff = item.x - centerX;
            const diff2 = item.y - centerY;
            return {
                x: centerX + diff * cos - diff2 * sin,
                y: centerY + diff * sin + diff2 * cos
            };
        });
        return mapped;
    }
    function toObjectLocalPoint(x2, y2, obj) {
        const objectBounds = getObjectBounds(obj);
        const centerX = objectBounds.x + objectBounds.w / 2;
        const centerY = objectBounds.y + objectBounds.h / 2;
        const angle = obj.angle || 0;
        const angleRad = -(angle * Math.PI / 180);
        const diff = x2 - centerX;
        const diff2 = y2 - centerY;
        return {
            x: centerX + diff * Math.cos(angleRad) - diff2 * Math.sin(angleRad),
            y: centerY + diff * Math.sin(angleRad) + diff2 * Math.cos(angleRad)
        };
    }
    function drawTextWithSpacing(context, text2, x2, y2, spacing = 0) {
        let value = x2;
        for (let num = 0; num < text2.length; num++) {
            const value2 = text2[num];
            context.fillText(value2, value, y2);
            value += context.measureText(value2).width + spacing;
        }
    }
    function findEditableObjectAt(x2, y2) {
        for (let diff = currentObjects.length - 1; diff >= 0; diff--) {
            const obj = currentObjects[diff];
            if (obj.is_fixed) {
                continue;
            }
            const objectBounds = getObjectBounds(obj);
            const flag = !!obj.angle;
            const toObjectLocalPoint2 = flag ? toObjectLocalPoint(x2, y2, obj) : {
                x: x2,
                y: y2
            };
            if (isPointInRect(objectBounds.x, objectBounds.y, objectBounds.w, objectBounds.h, toObjectLocalPoint2.x, toObjectLocalPoint2.y, hitPadding)) {
                return obj;
            }
        }
        return null;
    }
    function showFixedSlotRow(slotId) {
        const fixedSlotsInterface2 = document.getElementById("fixed-slots-interface");
        if (!fixedSlotsInterface2) {
            return;
        }
        fixedSlotsInterface2.style.display = "block";
        const els3 = fixedSlotsInterface2.querySelectorAll(".hn-form-row");
        els3.forEach(item => {
            const found = currentObjects.find(currentObject => String(currentObject.fixed_id) === String(item.dataset.slotId));
            if (String(item.dataset.slotId) === String(slotId) || found && found.is_fixed === false) {
                item.style.display = "flex";
                item.hidden = false;
            } else {
                item.style.display = "none";
                item.hidden = true;
            }
        });
    }
    function hideFixedSlotRows() {
        const fixedSlotsInterface2 = document.getElementById("fixed-slots-interface");
        if (!fixedSlotsInterface2) {
            return;
        }
        fixedSlotsInterface2.querySelectorAll(".hn-form-row").forEach(item => {
            item.hidden = true;
        });
    }
    function clampImagePan(obj) {
        const w = obj.w;
        const h = obj.h;
        const userImg = obj.userImg || obj.img;
        if (!userImg) {
            return;
        }
        const baseScale = obj.baseScale || 1;
        const scale = obj.scale || 1;
        const product = baseScale * scale;
        const product2 = userImg.width * product;
        const product3 = userImg.height * product;
        const num = 2;
        const num2 = 1.2;
        let clamped;
        let clamped2;
        if (product2 >= w) {
            clamped = (product2 - w) / 2;
        } else {
            clamped = (w - product2) / 2 * num;
        }
        const product4 = w * num2;
        clamped = Math.min(clamped, product4);
        if (product3 >= h) {
            clamped2 = (product3 - h) / 2;
        } else {
            clamped2 = (h - product3) / 2 * num;
        }
        const product5 = h * num2;
        clamped2 = Math.min(clamped2, product5);
        if (obj.pan_x == null) {
            obj.pan_x = 0;
        }
        if (obj.pan_y == null) {
            obj.pan_y = 0;
        }
        obj.pan_x = Math.max(-clamped, Math.min(clamped, obj.pan_x));
        obj.pan_y = Math.max(-clamped2, Math.min(clamped2, obj.pan_y));
    }
    const pointers = new Map();
    function trackPointer(e, x2, y2) {
        const rect = canvasWrapper.getBoundingClientRect();
        pointers.set(e.pointerId, {
            x: x2,
            y: y2,
            cx: e.clientX - rect.left,
            cy: e.clientY - rect.top
        });
    }
    let pinchState = {
        active: false,
        id1: null,
        id2: null,
        startDist: 0,
        center: {
            x: 0,
            y: 0
        },
        base: {
            w: 0,
            h: 0,
            size: 0
        },
        start: {
            x: 0,
            y: 0
        }
    };
    function getPointerDistance() {
        if (pointers.size < 2) {
            return 0;
        }
        const list = Array.from(pointers.values());
        return Math.hypot(list[0].x - list[1].x, list[0].y - list[1].y);
    }
    function getPointerCenter() {
        const list = Array.from(pointers.values());
        return {
            x: (list[0].x + list[1].x) / 2,
            y: (list[0].y + list[1].y) / 2
        };
    }
    function centerObjectAt(obj, cx, cy) {
        if (obj.type === "image") {
            obj.x = cx - obj.w / 2;
            obj.y = cy - obj.h / 2;
        } else {
            const measureText2 = measureText(obj);
            obj.x = cx - measureText2.w / 2;
            obj.y = cy - measureText2.h / 2;
        }
    }
    let lastTapTime = 0;
    let lastTappedObject = null;
    const doubleTapDelay = 300;
    productCanvas.addEventListener("pointerdown", e => {
        const {
            x: canvasPoint,
            y: canvasPoint2
        } = getCanvasPoint(e);
        trackPointer(e, canvasPoint, canvasPoint2);
        const now = Date.now();
        const value = selectedObject;
        const hitTestHandle2 = value ? hitTestHandle(value, canvasPoint, canvasPoint2) : null;
        let obj = null;
        if (hitTestHandle2) {
            obj = value;
        } else {
            obj = findEditableObjectAt(canvasPoint, canvasPoint2);
        }
        if (obj && obj.type === "image" && obj.is_fixed && !obj.userImg) {
            selectedObject = obj;
            pendingUploadSlotId = obj.fixed_id;
            showFixedSlotRow(pendingUploadSlotId);
            render();
            return;
        }
        if (obj && obj.type === "text" && lastTappedObject === obj && now - lastTapTime < doubleTapDelay) {
            e.preventDefault();
            selectedObject = obj;
            if (obj.is_fixed && obj.fixed_id != null) {
                showFixedSlotRow(obj.fixed_id);
                const el = document.querySelector(".hn-form-row[data-slot-id=\"" + obj.fixed_id + "\"]");
                const el2 = el ? el.querySelector("input[type=\"text\"]") : null;
                if (el2) {
                    el2.focus({
                        preventScroll: true
                    });
                    el2.select();
                    el2.click();
                }
            } else {
                editingTextObject = obj;
                const txtInput = document.getElementById("txt-input");
                const btnAddText = document.getElementById("btn-add-text");
                txtInput.value = editingTextObject.text;
                btnAddText.textContent = "SỬA TEXT";
                txtInput.focus({
                    preventScroll: true
                });
                txtInput.select();
                txtInput.click();
            }
            lastTapTime = 0;
            lastTappedObject = null;
            render();
            return;
        }
        lastTapTime = now;
        lastTappedObject = obj;
        if (!obj && pointers.size === 2) {
            selectedObject = null;
            hideTextToolbar();
            hideFixedSlotRows();
            interactionMode = "viewPinch";
            viewPinchState.active = true;
            const list = Array.from(pointers.values());
            viewPinchState.startDist = Math.hypot(list[0].cx - list[1].cx, list[0].cy - list[1].cy) || 1;
            viewPinchState.startScale = viewState.scale;
            viewPinchState.startCenter = {
                x: (list[0].cx + list[1].cx) / 2,
                y: (list[0].cy + list[1].cy) / 2
            };
            e.preventDefault();
            return;
        }
        if (!obj) {
            selectedObject = null;
            hideTextToolbar();
            hideFixedSlotRows();
            render();
            if (viewState.scale > 1 && pointers.size === 1) {
                interactionMode = "viewDragPending";
                viewPanState.active = false;
                const entry = pointers.get(e.pointerId);
                viewPanState.startCx = entry.cx;
                viewPanState.startCy = entry.cy;
                viewPanState.startTx = viewState.tx;
                viewPanState.startTy = viewState.ty;
            } else {
                interactionMode = null;
            }
            return;
        }
        selectedObject = obj;
        productCanvas.setPointerCapture(e.pointerId);
        if (selectedObject.is_fixed) {
            showFixedSlotRow(selectedObject.fixed_id);
        } else {
            hideFixedSlotRows();
        }
        if (pointers.size === 2) {
            interactionMode = "pinch";
            pinchState.active = true;
            const list = Array.from(pointers.values());
            pinchState.startDist = Math.hypot(list[0].x - list[1].x, list[0].y - list[1].y);
            pinchState.startAngle = Math.atan2(list[1].y - list[0].y, list[1].x - list[0].x) * 180 / Math.PI;
            if (selectedObject.type === "image" && selectedObject.is_fixed) {
                pinchState.base = {
                    scale: selectedObject.scale || 1,
                    angle: selectedObject.angle || 0
                };
            } else if (selectedObject.type === "image") {
                pinchState.base = {
                    w: selectedObject.w,
                    h: selectedObject.h,
                    angle: selectedObject.angle || 0
                };
            } else {
                pinchState.base = {
                    size: selectedObject.size,
                    angle: selectedObject.angle || 0
                };
            }
            e.preventDefault();
            render();
            return;
        }
        if (selectedObject.is_fixed && selectedObject.type === "text") {
            showTextToolbar(selectedObject);
            interactionMode = null;
            e.preventDefault();
            render();
            return;
        }
        const hitTestHandle3 = hitTestHandle(selectedObject, canvasPoint, canvasPoint2);
        showTextToolbar(selectedObject);
        e.preventDefault();
        if (selectedObject.type === "image" && selectedObject.is_fixed) {
            if (hitTestHandle3) {
                interactionMode = "resizeCorner";
                dragState.corner = hitTestHandle3;
                dragState.mx = canvasPoint;
                dragState.my = canvasPoint2;
                dragState.scale = selectedObject.scale || 1;
            } else {
                interactionMode = "drag";
                dragState.px = selectedObject.pan_x || 0;
                dragState.py = selectedObject.pan_y || 0;
                dragState.mx = canvasPoint;
                dragState.my = canvasPoint2;
            }
        } else if (hitTestHandle3) {
            if (hitTestHandle3 === "rotate") {
                interactionMode = "rotate";
                const rotatedBounds = getRotatedBounds(selectedObject);
                dragState.cx = rotatedBounds.x + rotatedBounds.w / 2;
                dragState.cy = rotatedBounds.y + rotatedBounds.h / 2;
                dragState.offset = Math.atan2(canvasPoint2 - dragState.cy, canvasPoint - dragState.cx) * 180 / Math.PI - (selectedObject.angle || 0);
            } else {
                interactionMode = "resizeCorner";
                const toObjectLocalPoint2 = selectedObject.angle ? toObjectLocalPoint(canvasPoint, canvasPoint2, selectedObject) : {
                    x: canvasPoint,
                    y: canvasPoint2
                };
                dragState.mx = toObjectLocalPoint2.x;
                dragState.my = toObjectLocalPoint2.y;
                dragState.box = getRotatedBounds(selectedObject);
                if (selectedObject.type === "text") {
                    dragState.font = selectedObject.size;
                }
            }
        } else {
            interactionMode = "drag";
            const objectBounds = getObjectBounds(selectedObject);
            dragState.dx = canvasPoint - objectBounds.x;
            dragState.dy = canvasPoint2 - objectBounds.y;
        }
        render();
    }, {
        passive: false
    });
    productCanvas.addEventListener("pointermove", e => {
        const {
            x: canvasPoint,
            y: canvasPoint2
        } = getCanvasPoint(e);
        if (pointers.has(e.pointerId)) {
            trackPointer(e, canvasPoint, canvasPoint2);
        }
        if (interactionMode === "viewPinch" && pointers.size === 2) {
            const list = Array.from(pointers.values());
            const dist = Math.hypot(list[0].cx - list[1].cx, list[0].cy - list[1].cy) || 1;
            const ratio3 = dist / (viewPinchState.startDist || 1);
            let product = (viewPinchState.startScale || 1) * ratio3;
            product = Math.max(viewState.min, Math.min(viewState.max, product));
            const obj = {
                x: (list[0].cx + list[1].cx) / 2,
                y: (list[0].cy + list[1].cy) / 2
            };
            zoomViewAt(obj.x, obj.y, product);
            e.preventDefault();
            return;
        }
        if (interactionMode === "viewDragPending" && pointers.size === 1) {
            const entry = pointers.get(e.pointerId);
            if (!entry) {
                return;
            }
            const diff = entry.cx - viewPanState.startCx;
            const diff2 = entry.cy - viewPanState.startCy;
            if (Math.hypot(diff, diff2) >= panThreshold) {
                interactionMode = "viewDrag";
                viewPanState.active = true;
                try {
                    productCanvas.setPointerCapture(e.pointerId);
                } catch (err) { }
                e.preventDefault();
            }
            return;
        }
        if (interactionMode === "viewDrag" && pointers.size === 1) {
            const entry = pointers.get(e.pointerId);
            if (!entry) {
                return;
            }
            viewState.tx = viewPanState.startTx + (entry.cx - viewPanState.startCx);
            viewState.ty = viewPanState.startTy + (entry.cy - viewPanState.startCy);
            clampViewPan();
            applyViewTransform();
            e.preventDefault();
            return;
        }
        if (!selectedObject || !interactionMode) {
            return;
        }
        const devicePixelRatio = window.devicePixelRatio || 1;
        const ratio = productCanvas.width / devicePixelRatio;
        const ratio2 = productCanvas.height / devicePixelRatio;
        if (interactionMode === "pinch" && pointers.size === 2) {
            const list = Array.from(pointers.values());
            const dist = Math.hypot(list[0].x - list[1].x, list[0].y - list[1].y);
            const angleDeg = Math.atan2(list[1].y - list[0].y, list[1].x - list[0].x) * 180 / Math.PI;
            const ratio3 = dist && pinchState.startDist ? dist / pinchState.startDist : 1;
            const diff = angleDeg - pinchState.startAngle;
            if (selectedObject.type === "image" && selectedObject.is_fixed) {
                let product = (pinchState.base.scale || selectedObject.scale || 1) * ratio3;
                const minScale = selectedObject.minScale || 0.3;
                const num = 4;
                product = Math.max(minScale, Math.min(product, num));
                selectedObject.scale = product;
                clampImagePan(selectedObject);
            } else {
                const designBounds = getDesignAreaBounds(ratio, ratio2);
                const maxW = designBounds.active ? designBounds.w : ratio * 0.9;
                const maxH = designBounds.active ? designBounds.h : ratio2 * 0.9;
                selectedObject.angle = pinchState.base.angle + diff;
                if (selectedObject.type === "image") {
                    let product = pinchState.base.w * ratio3;
                    let product2 = pinchState.base.h * ratio3;
                    const ratio4 = pinchState.base.w / (pinchState.base.h || 1);
                    if (product < minObjectSize) {
                        product = minObjectSize;
                    }
                    if (product2 < minObjectSize) {
                        product2 = minObjectSize;
                    }
                    if (product > maxW) {
                        product = maxW;
                        product2 = product / ratio4;
                    }
                    if (product2 > maxH) {
                        product2 = maxH;
                        product = product2 * ratio4;
                    }
                    selectedObject.w = product;
                    selectedObject.h = product2;
                } else {
                    let product = pinchState.base.size * ratio3;
                    product = Math.max(8, Math.min(300, Math.round(product)));
                    selectedObject.size = product;
                }
                clampObjectToBounds(selectedObject, designBounds);
            }
            render();
            showTextToolbar(selectedObject);
            e.preventDefault();
            return;
        }
        if (interactionMode === "rotate") {
            const rotatedBounds = getRotatedBounds(selectedObject);
            const centerX = rotatedBounds.x + rotatedBounds.w / 2;
            const centerY = rotatedBounds.y + rotatedBounds.h / 2;
            const angleDeg = Math.atan2(canvasPoint2 - centerY, canvasPoint - centerX) * 180 / Math.PI - dragState.offset;
            selectedObject.angle = Math.round(angleDeg * 10) / 10;
            clampObjectToBounds(selectedObject, getDesignAreaBounds(ratio, ratio2));
            render();
            showTextToolbar(selectedObject);
            e.preventDefault();
            return;
        }
        if (interactionMode === "resizeFixed" && selectedObject.type === "image" && selectedObject.is_fixed) {
            const diff = canvasPoint2 - dragState.my;
            const sum = 1 + diff / 200;
            let product = (dragState.scale || selectedObject.scale || 1) * sum;
            const minScale = selectedObject.minScale || 0.3;
            const num = 4;
            product = Math.max(minScale, Math.min(product, num));
            selectedObject.scale = product;
            render();
            e.preventDefault();
            return;
        }
        if (interactionMode === "drag") {
            if (selectedObject.is_fixed && selectedObject.type === "image") {
                const diff3 = canvasPoint - dragState.mx;
                const diff4 = canvasPoint2 - dragState.my;
                const angleRad = (selectedObject.angle || 0) * Math.PI / 180;
                const cos = Math.cos(-angleRad);
                const sin = Math.sin(-angleRad);
                const diff5 = diff3 * cos - diff4 * sin;
                const sum3 = diff3 * sin + diff4 * cos;
                selectedObject.pan_x = (dragState.px || 0) + diff5;
                selectedObject.pan_y = (dragState.py || 0) + sum3;
                const userImg = selectedObject.userImg || selectedObject.img;
                if (userImg) {
                    clampImagePan(selectedObject);
                }
                render();
                e.preventDefault();
                return;
            }
            if (selectedObject.is_fixed === true) {
                return;
            }
            const x = selectedObject.x;
            const y = selectedObject.y;
            let diff = canvasPoint - dragState.dx;
            let diff2 = canvasPoint2 - dragState.dy;
            const objectBounds = getObjectBounds(selectedObject);
            const sum = diff + objectBounds.w / 2;
            const sum2 = diff2 + objectBounds.h / 2;
            const ratio3 = ratio / 2;
            const ratio4 = ratio2 / 2;
            snapGuides.x = Math.abs(sum - ratio3) < snapThreshold;
            snapGuides.y = Math.abs(sum2 - ratio4) < snapThreshold;
            if (snapGuides.x) {
                diff = ratio3 - objectBounds.w / 2;
            }
            if (snapGuides.y) {
                diff2 = ratio4 - objectBounds.h / 2;
            }
            let value = diff;
            let value2 = diff2;
            if (hasDesignMask) {
                if (!isObjectInsideMask(selectedObject, value, value2)) {
                    const diff3 = value - x;
                    const diff4 = value2 - y;
                    const dist = Math.hypot(diff3, diff4);
                    if (dist > 0) {
                        const sum3 = x + diff3 * (dist - 1) / dist;
                        const sum4 = y + diff4 * (dist - 1) / dist;
                        if (isObjectInsideMask(selectedObject, sum3, sum4)) {
                            value = sum3;
                            value2 = sum4;
                        } else {
                            value = x;
                            value2 = y;
                        }
                    } else {
                        value = x;
                        value2 = y;
                    }
                }
            }
            selectedObject.x = value;
            selectedObject.y = value2;
            clampObjectToBounds(selectedObject, getDesignAreaBounds(ratio, ratio2));
            render();
            showTextToolbar(selectedObject);
            e.preventDefault();
            return;
        }
        if (interactionMode === "resizeCorner") {
            resizeObjectByCorner(selectedObject, dragState.corner, canvasPoint, canvasPoint2);
            render();
            showTextToolbar(selectedObject);
            e.preventDefault();
            return;
        }
    }, {
        passive: false
    });
    canvasWrapper.addEventListener("wheel", e => {
        if (!e.ctrlKey) {
            return;
        }
        e.preventDefault();
        const rect = canvasWrapper.getBoundingClientRect();
        const diff = e.clientX - rect.left;
        const diff2 = e.clientY - rect.top;
        const num = e.deltaY < 0 ? 1.08 : 1 / 1.08;
        zoomViewAt(diff, diff2, viewState.scale * num);
    }, {
        passive: false
    });
    canvasWrapper.addEventListener("click", () => {
        if (!pendingUploadSlotId) {
            return;
        }
        const value = pendingUploadSlotId;
        pendingUploadSlotId = null;
        showFixedSlotRow(value);
        const value2 = document.getElementById("upload-input-" + value);
        if (value2) {
            value2.click();
        }
    });
    function onPointerUp(e) {
        try {
            productCanvas.releasePointerCapture(e.pointerId);
        } catch (err) { }
        const flag = interactionMode === "pinch";
        pointers.delete(e.pointerId);
        if (flag && pointers.size < 2) {
            pinchState.active = false;
            if (pointers.size === 1 && selectedObject) {
                interactionMode = "drag";
                const rect = Array.from(pointers.values())[0];
                const objectBounds = getObjectBounds(selectedObject);
                dragState.dx = rect.x - objectBounds.x;
                dragState.dy = rect.y - objectBounds.y;
            } else {
                interactionMode = null;
            }
        }
        if (pointers.size === 0) {
            interactionMode = null;
        }
        if (pointers.size === 0) {
            interactionMode = null;
            if (snapGuides.x || snapGuides.y) {
                snapGuides = {
                    x: false,
                    y: false
                };
                render();
            }
        }
        if (interactionMode === "viewPinch" && pointers.size < 2) {
            viewPinchState.active = false;
            interactionMode = null;
            applyViewTransform();
        }
    }
    productCanvas.addEventListener("pointerup", onPointerUp, {
        passive: true
    });
    productCanvas.addEventListener("pointercancel", onPointerUp, {
        passive: true
    });
    productCanvas.addEventListener("pointerleave", onPointerUp, {
        passive: true
    });
    function showTextToolbar(obj) {
        const textToolbar2 = document.getElementById("text-toolbar");
        if (!textToolbar2 || !obj) {
            if (textToolbar2) {
                textToolbar2.style.display = "none";
            }
            return;
        }
        textToolbar2.style.display = "flex";
        const obj2 = {
            font: document.getElementById("tb-font-trigger"),
            size: document.getElementById("tb-size"),
            color: document.getElementById("tb-color-trigger")
        };
        const tbIconColorTrigger2 = document.getElementById("tb-icon-color-trigger");
        Object.values(obj2).forEach(value => {
            if (value) {
                value.style.display = "none";
            }
        });
        if (tbIconColorTrigger2) {
            tbIconColorTrigger2.style.display = "none";
        }
        const currentVariation = getCurrentVariation();
        const flag = HN_WIZARD.designStyle === "patch" && currentVariation && currentVariation.fixed_text_color && currentVariation.fixed_text_color.trim();
        if (obj.type === "text") {
            Object.values(obj2).forEach(value => {
                if (value) {
                    value.style.display = "block";
                }
            });
            if (flag && obj2.color) {
                obj2.color.style.display = "none";
            }
            if (obj2.size) {
                obj2.size.value = obj.size;
            }
            const found = Object.keys(fonts).find(key => fonts[key] === obj.font) || "Font";
            if (obj2.font) {
                obj2.font.textContent = found + " ▾";
            }
            const tbColorDot = document.getElementById("tb-color-dot");
            if (tbColorDot) {
                tbColorDot.style.background = obj.color || "#fff";
            }
        } else if (obj.type === "image") {
            if (iconsColorable && obj.isSvg && obj2.color) {
                if (flag) {
                    obj2.color.style.display = "none";
                } else {
                    obj2.color.style.display = "block";
                }
                const tbColorDot = document.getElementById("tb-color-dot");
                if (tbColorDot) {
                    tbColorDot.style.background = obj.color || "#fff";
                }
            }
        }
    }
    function hideTextToolbar() {
        textToolbar.style.display = "none";
    }
    ["resize"].forEach(item => {
        window.addEventListener(item, () => {
            if (selectedObject && selectedObject.type === "text") {
                showTextToolbar(selectedObject);
                const txtInputPanel = document.getElementById("txt-input-panel");
                const panelTextSize = document.getElementById("panel-text-size");
                if (txtInputPanel) {
                    txtInputPanel.value = selectedObject.text;
                }
                if (panelTextSize) {
                    panelTextSize.value = selectedObject.size || 24;
                }
            } else if (selectedObject && selectedObject.type === "image" && iconsColorable) {
                showTextToolbar(selectedObject);
            } else {
                hideTextToolbar();
            }
        }, {
            passive: true
        });
    });
    document.getElementById("tb-size").onchange = function () {
        if (selectedObject?.type === "text") {
            selectedObject.size = parseInt(this.value, 10) || 24;
            render();
            if (selectedObject && selectedObject.type === "text") {
                showTextToolbar(selectedObject);
            } else {
                hideTextToolbar();
            }
        }
    };
    document.getElementById("tb-close").onclick = () => {
        hideTextToolbar();
        selectedObject = null;
        render();
    };
    function addOrUpdateText() {
        const txtInput = document.getElementById("txt-input");
        const value = txtInput.value;
        if (editingTextObject) {
            editingTextObject.text = value;
            const devicePixelRatio = window.devicePixelRatio || 1;
            const ratio = productCanvas.width / devicePixelRatio;
            const ratio2 = productCanvas.height / devicePixelRatio;
            clampObjectToBounds(editingTextObject, getDesignAreaBounds(ratio, ratio2));
            txtInput.value = "";
            document.getElementById("btn-add-text").textContent = "Thêm Text";
            editingTextObject = null;
            render();
        } else {
            if (!value) {
                return;
            }
            const obj = {
                type: "text",
                text: value,
                font: fonts[window.__SELECTED_FONT] || window.__SELECTED_FONT || "Arial",
                fontSlug: window.__SELECTED_FONT || "Arial",
                size: isMobile ? 34 : 28,
                color: window.__SELECTED_COLOR_HEX || "#ffffff",
                x: 0,
                y: 0,
                angle: 0
            };
            const devicePixelRatio = window.devicePixelRatio || 1;
            const ratio = productCanvas.width / devicePixelRatio;
            const ratio2 = productCanvas.height / devicePixelRatio;
            const designBounds = getDesignAreaBounds(ratio, ratio2);
            let measureText2 = measureText(obj);
            if (designBounds.active && measureText2.w > designBounds.w * 0.9 && measureText2.w > 0) {
                obj.size = Math.max(8, Math.floor(obj.size * (designBounds.w * 0.9) / measureText2.w));
                measureText2 = measureText(obj);
            }
            obj.x = designBounds.minX + designBounds.w / 2 - measureText2.w / 2;
            obj.y = designBounds.minY + designBounds.h / 2 - measureText2.h / 2;
            clampObjectToBounds(obj, designBounds);
            currentObjects.push(obj);
            selectedObject = obj;
            showTextToolbar(obj);
            render();
            txtInput.value = "";
        }
    }
    document.getElementById("btn-add-text").onclick = addOrUpdateText;
    document.getElementById("txt-input").addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            document.getElementById("btn-add-text").click();
        }
    });
    const imgSourceModal = document.getElementById("img-source-modal");
    const imgSourceBackdrop = document.getElementById("img-source-backdrop");
    const btnOpenImageSource = document.getElementById("btn-open-image-source");
    const imgSourceClose = document.getElementById("img-source-close");
    const hnTabBtnList = document.querySelectorAll(".hn-tab-btn");
    const tabIcons = document.getElementById("tab-icons");
    const tabUpload = document.getElementById("tab-upload");
    const modalOpenFile = document.getElementById("modal-open-file");
    const imgUpload = document.getElementById("img-upload");
    function openImageSourceModal() {
        imgSourceModal.style.display = "grid";
        imgSourceBackdrop.style.display = "block";
    }
    function closeImageSourceModal() {
        imgSourceModal.style.display = "none";
        imgSourceBackdrop.style.display = "none";
    }
    btnOpenImageSource.addEventListener("click", openImageSourceModal);
    imgSourceClose.addEventListener("click", closeImageSourceModal);
    imgSourceBackdrop.addEventListener("click", closeImageSourceModal);
    hnTabBtnList.forEach(item => {
        item.addEventListener("click", () => {
            hnTabBtnList.forEach(item2 => item2.classList.remove("active"));
            item.classList.add("active");
            const tab = item.dataset.tab;
            if (tab === "icons") {
                tabIcons.style.display = "block";
                tabUpload.style.display = "none";
            } else {
                tabIcons.style.display = "none";
                tabUpload.style.display = "block";
            }
        });
    });
    function renderVariationGraphics(list) {
        const hnPanelGraphicsSection = document.getElementById("hn-panel-graphics-section");
        const hnNonpanelGraphicsSection = document.getElementById("hn-nonpanel-graphics-section");
        const panelGraphicsGrid2 = document.getElementById("panel-graphics-grid");
        const nonpanelGraphicsGrid2 = document.getElementById("nonpanel-graphics-grid");
        if (list && list.length > 0) {
            let str = "";
            const found = currentObjects.find(currentObject => currentObject.isVariationGraphic);
            if (found) {
                const found2 = list.find(item => item.title === found.originalTitle) || list.find(item => item.full === found.originalSrc);
                if (found2) {
                    str = found2.full;
                    if (found.originalSrc !== found2.full) {
                        found.originalSrc = found2.full;
                        const img2 = new Image();
                        img2.crossOrigin = "anonymous";
                        img2.onload = function () {
                            found.img = img2;
                            render();
                        };
                        let full = found2.full;
                        if (full && full.indexOf("data:") !== 0) {
                            full += (full.indexOf("?") >= 0 ? "&" : "?") + "cors_cb=" + new Date().getTime();
                        }
                        img2.src = full;
                    }
                } else {
                    str = list[0].full;
                    setVariationGraphic(list[0].full, list[0].title);
                }
            } else {
                str = list[0].full;
                setVariationGraphic(list[0].full, list[0].title);
            }
            let str2 = "";
            list.forEach(item => {
                const str3 = item.full === str ? "selected" : "";
                str2 += "\n                    <div class=\"panel-graphic-item " + str3 + "\" data-full=\"" + item.full + "\" title=\"" + item.title + "\">\n                        <img src=\"" + item.full + "\" alt=\"" + item.title + "\">\n                    </div>\n                ";
            });
            if (panelGraphicsGrid2) {
                panelGraphicsGrid2.innerHTML = str2;
            }
            if (nonpanelGraphicsGrid2) {
                nonpanelGraphicsGrid2.innerHTML = str2;
            }
            if (hnPanelGraphicsSection) {
                hnPanelGraphicsSection.style.display = "block";
            }
            if (hnNonpanelGraphicsSection) {
                hnNonpanelGraphicsSection.style.display = "block";
            }
        } else {
            if (panelGraphicsGrid2) {
                panelGraphicsGrid2.innerHTML = "";
            }
            if (nonpanelGraphicsGrid2) {
                nonpanelGraphicsGrid2.innerHTML = "";
            }
            if (hnPanelGraphicsSection) {
                hnPanelGraphicsSection.style.display = "none";
            }
            if (hnNonpanelGraphicsSection) {
                hnNonpanelGraphicsSection.style.display = "none";
            }
        }
    }
    function setVariationGraphic(url2, title2) {
        const img2 = new Image();
        img2.crossOrigin = "anonymous";
        img2.onload = function () {
            currentObjects = currentObjects.filter(currentObject => !currentObject.isVariationGraphic);
            const obj = {
                type: "image",
                img: img2,
                x: 0,
                y: 0,
                w: 0,
                h: 0,
                angle: 0,
                is_fixed: true,
                isVariationGraphic: true,
                originalSrc: url2,
                originalTitle: title2
            };
            currentObjects.unshift(obj);
            selectedObject = null;
            hideTextToolbar();
            render();
        };
        let value = url2;
        if (value && value.indexOf("data:") !== 0) {
            value += (value.indexOf("?") >= 0 ? "&" : "?") + "cors_cb=" + new Date().getTime();
        }
        img2.src = value;
    }
    const panelGraphicsGrid = document.getElementById("panel-graphics-grid");
    if (panelGraphicsGrid) {
        panelGraphicsGrid.addEventListener("click", function (e) {
            const closestEl = e.target.closest(".panel-graphic-item");
            if (!closestEl) {
                return;
            }
            selectVariationGraphic(closestEl);
        });
    }
    const nonpanelGraphicsGrid = document.getElementById("nonpanel-graphics-grid");
    if (nonpanelGraphicsGrid) {
        nonpanelGraphicsGrid.addEventListener("click", function (e) {
            const closestEl = e.target.closest(".panel-graphic-item");
            if (!closestEl) {
                return;
            }
            selectVariationGraphic(closestEl);
        });
    }
    function selectVariationGraphic(el) {
        const full = el.dataset.full;
        const currentVariation = getCurrentVariation();
        let str = "";
        if (currentVariation && currentVariation.graphics) {
            const found = currentVariation.graphics.find(graphic => graphic.full === full);
            if (found) {
                str = found.title;
            }
        }
        const value = str || el.title || "Graphic";
        const list = [document.getElementById("panel-graphics-grid"), document.getElementById("nonpanel-graphics-grid")];
        list.forEach(item => {
            if (!item) {
                return;
            }
            const els3 = item.querySelectorAll(".panel-graphic-item");
            els3.forEach(item2 => {
                if (item2.dataset.full === full) {
                    item2.classList.add("selected");
                } else {
                    item2.classList.remove("selected");
                }
            });
        });
        if (full) {
            setVariationGraphic(full, value);
        } else {
            currentObjects = currentObjects.filter(currentObject => !currentObject.isVariationGraphic);
            render();
        }
    }
    const iconsGrid = document.getElementById("icons-grid");
    function addIconImage(url2, title2 = "Icon", svgText = null) {
        const img2 = new Image();
        img2.crossOrigin = "anonymous";
        const value = function () {
            const currentVariation = getCurrentVariation();
            if (currentVariation && currentVariation.fixed_text_color) {
                return currentVariation.fixed_text_color.trim();
            } else {
                return "";
            }
        }();
        const rawInitialColor = HN_WIZARD.designStyle === "patch" && value ? value : window.__SELECTED_COLOR_HEX || "#ffffff";
        const usedIconColors = getUsedIconColors(null);
        const value2 = (HN_WIZARD.designStyle !== "patch" && svgText && iconsColorable && usedIconColors.length >= 2 && !usedIconColors.includes(rawInitialColor.trim().toLowerCase()))
            ? usedIconColors[0]
            : rawInitialColor;
        let value3 = url2;
        let value4 = svgText;
        if (svgText && iconsColorable) {
            try {
                const dOMParser = new DOMParser();
                const value6 = dOMParser.parseFromString(svgText, "image/svg+xml");
                const documentElement = value6.documentElement;
                const els3 = documentElement.querySelectorAll("path, rect, circle, ellipse, polygon, polyline, text, g");
                els3.forEach(item => {
                    const closestEl = item.closest("[id=\"dont\"]");
                    if (!closestEl) {
                        if (item.getAttribute("fill") !== "none") {
                            item.setAttribute("fill", value2);
                        }
                    }
                });
                const xMLSerializer = new XMLSerializer();
                value4 = xMLSerializer.serializeToString(documentElement);
                let str = "";
                try {
                    str = btoa(value4);
                } catch (err) {
                    str = btoa(unescape(encodeURIComponent(value4)));
                }
                value3 = "data:image/svg+xml;base64," + str;
            } catch (err) {
                console.error("Lỗi khi tô màu SVG ban đầu:", err);
            }
        }
        img2.onload = function () {
            const ratio = img2.width / img2.height || 1;
            let num = isMobile ? 120 : 100;
            let ratio2 = num / ratio;
            const devicePixelRatio = window.devicePixelRatio || 1;
            const canvasW = productCanvas ? productCanvas.width / devicePixelRatio : 500;
            const canvasH = productCanvas ? productCanvas.height / devicePixelRatio : 500;
            const designBounds = getDesignAreaBounds(canvasW, canvasH);
            let posX = 50;
            let posY = 50;
            if (designBounds.active) {
                if (num > designBounds.w * 0.8) {
                    num = Math.max(20, designBounds.w * 0.8);
                    ratio2 = num / ratio;
                }
                if (ratio2 > designBounds.h * 0.8) {
                    ratio2 = Math.max(20, designBounds.h * 0.8);
                    num = ratio2 * ratio;
                }
                posX = designBounds.minX + designBounds.w / 2 - num / 2;
                posY = designBounds.minY + designBounds.h / 2 - ratio2 / 2;
            }
            const obj = {
                type: "image",
                img: img2,
                x: posX,
                y: posY,
                w: num,
                h: ratio2,
                angle: 0,
                isSvg: !!svgText,
                svgText: svgText,
                originalSrc: url2,
                color: value2,
                originalTitle: title2
            };
            clampObjectToBounds(obj, designBounds);
            currentObjects.push(obj);
            selectedObject = obj;
            applyFixedTextColor();
            hideTextToolbar();
            render();
            updateExtraIconNotice();
            closeImageSourceModal();
        };
        let value5 = value3;
        if (value5 && value5.indexOf("data:") !== 0) {
            value5 += (value5.indexOf("?") >= 0 ? "&" : "?") + "cors_cb=" + new Date().getTime();
        }
        img2.src = value5;
    }
    if (iconsGrid) {
        iconsGrid.addEventListener("click", async function (e) {
            const closestEl = e.target.closest(".hn-icon-item");
            if (!closestEl) {
                return;
            }
            const full = closestEl.dataset.full;
            if (!full) {
                return;
            }
            const pricing = getExtraIconPricing();
            if (pricing.unitPrice > 0 && pricing.totalIcons >= pricing.freeLimit) {
                const nextIndex = pricing.totalIcons + 1;
                const totalExtraAfter = (nextIndex - pricing.freeLimit) * pricing.unitPrice;
                const accepted = await confirmExtraIconPopup(nextIndex, pricing.unitPrice, totalExtraAfter, pricing.freeLimit);
                if (!accepted) {
                    return;
                }
            }
            let str = "";
            const value = full.replace(/^https?:/, "");
            if (HN_WIZARD.icons && (HN_WIZARD.icons[full] || HN_WIZARD.icons[value])) {
                str = HN_WIZARD.icons[full] || HN_WIZARD.icons[value];
            } else {
                const title = closestEl.title || "";
                const value2 = full.substring(full.lastIndexOf("/") + 1).split(".")[0];
                str = title.trim() ? title : value2.replace(/-/g, " ");
            }
            const flag = full.split("?")[0].endsWith(".svg");
            if (flag && iconsColorable) {
                try {
                    const fetch2 = await fetch(full);
                    if (!fetch2.ok) {
                        throw new Error("Network response was not ok");
                    }
                    const text = await fetch2.text();
                    addIconImage(full, str, text);
                } catch (err) {
                    console.error("Failed to fetch SVG:", err);
                    addIconImage(full, str);
                }
            } else {
                addIconImage(full, str);
            }
        });
    }
    const tbIconColorTrigger = document.getElementById("tb-icon-color-trigger");
    const tbIconColorPopover = document.getElementById("tb-icon-color-popover");
    const tbIconColorGrid = document.getElementById("tb-icon-color-grid");
    if (tbIconColorTrigger) {
        tbIconColorTrigger.addEventListener("click", () => {
            hideElement(tbFontPopover);
            hideElement(tbColorPopover);
            togglePopover(tbIconColorPopover, tbIconColorTrigger);
        });
    }
    if (tbIconColorGrid) {
        tbIconColorGrid.addEventListener("click", e => {
            const closestEl = e.target.closest(".hn-thumb");
            if (!closestEl || !selectedObject || !selectedObject.isSvg || !selectedObject.svgText) {
                return;
            }
            const hex = closestEl.dataset.hex;
            if (!canUseIconColor(hex, selectedObject)) {
                alert("Mỗi sản phẩm chỉ được chọn tối đa 2 màu cho icon.");
                hideElement(tbIconColorPopover);
                return;
            }
            tbIconColorGrid.querySelectorAll(".hn-thumb").forEach(item => item.classList.remove("selected"));
            closestEl.classList.add("selected");
            selectedObject.color = hex;
            try {
                const dOMParser = new DOMParser();
                const value = dOMParser.parseFromString(selectedObject.svgText, "image/svg+xml");
                const documentElement = value.documentElement;
                const els3 = documentElement.querySelectorAll("path, rect, circle, ellipse, polygon, polyline, text, g");
                els3.forEach(item => {
                    const closestEl2 = item.closest("[id=\"dont\"]");
                    if (!closestEl2) {
                        if (item.getAttribute("fill") !== "none") {
                            item.setAttribute("fill", hex);
                        }
                    }
                });
                const xMLSerializer = new XMLSerializer();
                const value2 = xMLSerializer.serializeToString(documentElement);
                const str = "data:image/svg+xml;base64," + btoa(value2);
                const img2 = new Image();
                img2.crossOrigin = "anonymous";
                img2.onload = () => {
                    selectedObject.img = img2;
                    render();
                    showTextToolbar(selectedObject);
                };
                img2.src = str;
            } catch (err) {
                console.error("Lỗi khi xử lý SVG:", err);
                alert("Đã có lỗi xảy ra khi tô màu icon. Vui lòng thử lại.");
            }
            hideElement(tbIconColorPopover);
        });
    }
    if (tbFontGrid) {
        const createFontThumb = arg => {
            const divEl = document.createElement("div");
            divEl.className = "hn-thumb";
            divEl.title = arg;
            const value = fontThumbs && fontThumbs[arg] || null;
            if (value) {
                const imgEl = document.createElement("img");
                imgEl.src = value;
                imgEl.alt = arg;
                imgEl.loading = "lazy";
                imgEl.style.objectFit = "contain";
                divEl.appendChild(imgEl);
            } else {
                divEl.style.display = "grid";
                divEl.style.placeItems = "center";
                divEl.style.minHeight = "44px";
                const spanEl = document.createElement("span");
                spanEl.textContent = arg;
                spanEl.style.fontFamily = fonts[arg] || "\"" + arg + "\", system-ui, sans-serif";
                spanEl.style.fontSize = "16px";
                divEl.appendChild(spanEl);
            }
            const onFontThumbClick = async () => {
                const tbFontTrigger2 = document.getElementById("tb-font-trigger");
                const textContent = tbFontTrigger2.textContent;
                const value2 = fonts[arg] || arg;
                const flag = fonts[arg] !== arg;
                try {
                    if (!flag) {
                        tbFontTrigger2.textContent = "Đang tải...";
                        await document.fonts.load("1em \"" + value2 + "\"");
                        if (!document.fonts.check("1em \"" + value2 + "\"")) {
                            throw new Error("Không tìm thấy file font hoặc lỗi tải file.");
                        }
                    }
                    tbFontGrid.querySelectorAll(".hn-thumb").forEach(item => item.classList.remove("selected"));
                    divEl.classList.add("selected");
                    window.__SELECTED_FONT = arg;
                    if (selectedObject && selectedObject.type === "text") {
                        selectedObject.font = value2;
                        selectedObject.fontSlug = arg;
                        render();
                        showTextToolbar(selectedObject);
                    }
                    tbFontTrigger2.textContent = arg + " ▾";
                    closeAllPopovers();
                } catch (err) {
                    console.error("Không thể tải font:", arg, err);
                    alert("Lỗi: Không thể tải font " + arg + ". Vui lòng thử lại.");
                    tbFontTrigger2.textContent = textContent;
                    const __SELECTED_FONT = window.__SELECTED_FONT || defaultFont || Object.keys(fonts)[0];
                    tbFontGrid.querySelectorAll(".hn-thumb").forEach(item => {
                        item.classList.toggle("selected", item.title === __SELECTED_FONT);
                    });
                }
            };
            divEl.addEventListener("click", onFontThumbClick);
            return divEl;
        };
        const keys = Object.keys(fonts);
        if (keys.length) {
            keys.forEach(key => tbFontGrid.appendChild(createFontThumb(key)));
            const value = defaultFont || keys[0];
            const found = [...tbFontGrid.children].find(item => item.title === value);
            if (found) {
                found.classList.add("selected");
            }
            document.getElementById("tb-font-trigger").textContent = value + " ▾";
        } else {
            tbFontGrid.innerHTML = "<div class=\"hn-empty\">Chưa có font hợp lệ (kiểm tra thư mục /fonts và slug pa_font).</div>";
        }
    }
    if (tbColorGrid) {
        (function addColorSearchBox() {
            if (document.getElementById("tb-color-search")) {
                return;
            }
            const tbPopBody = document.querySelector("#tb-color-popover .tb-pop-body");
            const inputEl = document.createElement("input");
            inputEl.type = "text";
            inputEl.id = "tb-color-search";
            inputEl.placeholder = "Tìm màu theo tên hoặc mã hex...";
            tbPopBody.prepend(inputEl);
            inputEl.addEventListener("input", () => renderColorGrid(inputEl.value.trim().toLowerCase()));
        })();
        let __SELECTED_COLOR_HEX = window.__SELECTED_COLOR_HEX;
        function createColorSwatch({
            name: colorName,
            hex: hex
        }) {
            const divEl = document.createElement("div");
            divEl.className = "hn-thumb";
            divEl.setAttribute("role", "option");
            const divEl2 = document.createElement("div");
            divEl2.className = "sw";
            divEl2.style.background = hex;
            const divEl3 = document.createElement("div");
            divEl3.className = "meta";
            const divEl4 = document.createElement("div");
            divEl4.className = "name";
            divEl4.textContent = colorName || hex;
            const divEl5 = document.createElement("div");
            divEl5.className = "hex";
            divEl5.textContent = hex.toLowerCase();
            divEl3.appendChild(divEl4);
            divEl3.appendChild(divEl5);
            const divEl6 = document.createElement("div");
            divEl6.className = "tick";
            divEl6.textContent = "✓";
            divEl.appendChild(divEl2);
            divEl.appendChild(divEl3);
            divEl.appendChild(divEl6);
            if ((hex || "").toLowerCase() === (__SELECTED_COLOR_HEX || "").toLowerCase()) {
                divEl.classList.add("selected");
            }
            divEl.addEventListener("click", () => {
                tbColorGrid.querySelectorAll(".hn-thumb").forEach(item => item.classList.remove("selected"));
                divEl.classList.add("selected");
                __SELECTED_COLOR_HEX = hex;
                window.__SELECTED_COLOR_HEX = hex;
                document.getElementById("tb-color-dot").style.background = hex;
                if (selectedObject && selectedObject.type === "text") {
                    selectedObject.color = hex;
                    render();
                    if (selectedObject && selectedObject.type === "text") {
                        showTextToolbar(selectedObject);
                    } else {
                        hideTextToolbar();
                    }
                }
                (function value() {
                    document.getElementById("tb-color-popover")?.setAttribute("hidden", "");
                })();
            });
            return divEl;
        }
        const colorTextFromPHP = HN_WIZARD.colorTextFromPHP || [];
        function renderColorGrid(query = "") {
            tbColorGrid.innerHTML = "";
            tbColorGrid.classList.add("large");
            if (typeof tbIconColorGrid !== "undefined" && tbIconColorGrid) {
                tbIconColorGrid.innerHTML = "";
                tbIconColorGrid.classList.add("large");
            }
            const filtered = (colorTextPalette || []).filter(item => {
                const value = ((item.name || "") + " " + (item.hex || "")).toLowerCase();
                return !query || value.includes(query);
            });
            if (!filtered.length) {
                const divEl = document.createElement("div");
                divEl.className = "hn-empty";
                divEl.textContent = "Không tìm thấy màu phù hợp.";
                tbColorGrid.appendChild(divEl);
                if (typeof tbIconColorGrid !== "undefined" && tbIconColorGrid) {
                    tbIconColorGrid.appendChild(divEl.cloneNode(true));
                }
                return;
            }
            filtered.forEach(item => {
                const divEl = document.createElement("div");
                divEl.className = "hn-thumb";
                divEl.setAttribute("role", "option");
                divEl.dataset.hex = item.hex || "#ffffff";
                if (item.url) {
                    const imgEl = document.createElement("img");
                    imgEl.src = item.url;
                    imgEl.alt = item.name || item.slug;
                    imgEl.loading = "lazy";
                    divEl.appendChild(imgEl);
                } else {
                    const divEl2 = document.createElement("div");
                    divEl2.style.width = "100%";
                    divEl2.style.height = "100%";
                    divEl2.style.background = item.hex || "#fff";
                    divEl.appendChild(divEl2);
                }
                if (item.hex.toLowerCase() === window.__SELECTED_COLOR_HEX.toLowerCase()) {
                    divEl.classList.add("selected");
                }
                divEl.addEventListener("click", () => {
                    tbColorGrid.querySelectorAll(".hn-thumb").forEach(item2 => item2.classList.remove("selected"));
                    divEl.classList.add("selected");
                    window.__SELECTED_COLOR_HEX = item.hex || "#ffffff";
                    const tbColorDot2 = document.getElementById("tb-color-dot");
                    if (tbColorDot2) {
                        tbColorDot2.style.background = window.__SELECTED_COLOR_HEX || "#ffffff";
                    }
                    if (HN_WIZARD.designStyle === "patch") {
                        currentObjects.forEach(currentObject => {
                            if (currentObject.type === "text") {
                                currentObject.color = window.__SELECTED_COLOR_HEX;
                            } else if (currentObject.type === "image" && currentObject.isSvg && currentObject.svgText) {
                                currentObject.color = window.__SELECTED_COLOR_HEX;
                                recolorSvgObject(currentObject, window.__SELECTED_COLOR_HEX);
                            }
                        });
                        render();
                    } else if (selectedObject && selectedObject.type === "text") {
                        selectedObject.color = window.__SELECTED_COLOR_HEX;
                        render();
                        showTextToolbar(selectedObject);
                    } else if (selectedObject && selectedObject.type === "image" && selectedObject.isSvg && selectedObject.svgText) {
                        if (!canUseIconColor(window.__SELECTED_COLOR_HEX, selectedObject)) {
                            alert("Mỗi sản phẩm chỉ được chọn tối đa 2 màu cho icon.");
                            closeAllPopovers();
                            return;
                        }
                        try {
                            const dOMParser = new DOMParser();
                            const value = dOMParser.parseFromString(selectedObject.svgText, "image/svg+xml");
                            const documentElement = value.documentElement;
                            const els3 = documentElement.querySelectorAll("path, rect, circle, ellipse, polygon, polyline, text, g");
                            els3.forEach(item2 => {
                                const closestEl = item2.closest("[id=\"dont\"]");
                                if (!closestEl) {
                                    if (item2.getAttribute("fill") !== "none") {
                                        item2.setAttribute("fill", window.__SELECTED_COLOR_HEX);
                                    }
                                }
                            });
                            const xMLSerializer = new XMLSerializer();
                            const value2 = xMLSerializer.serializeToString(documentElement);
                            let str = "";
                            try {
                                str = btoa(value2);
                            } catch (err) {
                                str = btoa(unescape(encodeURIComponent(value2)));
                            }
                            const str2 = "data:image/svg+xml;base64," + str;
                            const img2 = new Image();
                            img2.crossOrigin = "anonymous";
                            img2.onload = () => {
                                selectedObject.img = img2;
                                selectedObject.color = window.__SELECTED_COLOR_HEX;
                                render();
                                showTextToolbar(selectedObject);
                            };
                            img2.src = str2;
                        } catch (err) {
                            console.error("Lỗi khi xử lý SVG:", err);
                        }
                    }
                    closeAllPopovers();
                });
                tbColorGrid.appendChild(divEl);
                if (typeof tbIconColorGrid !== "undefined" && tbIconColorGrid) {
                    const clone = divEl.cloneNode(true);
                    tbIconColorGrid.appendChild(clone);
                }
            });
        }
        renderColorGrid();
        const tbColorDot = document.getElementById("tb-color-dot");
        if (tbColorDot) {
            tbColorDot.style.background = window.__SELECTED_COLOR_HEX || "#ffffff";
        }
    }
    const step3DesignedImg = document.getElementById("step3-designed-img");
    const step3DesignedLink = document.getElementById("step3-designed-link");
    const step3DesignedA = document.getElementById("step3-designed-a");
    const hnUploading = document.getElementById("hn-uploading");
    function getTextDefaults() {
        const found = currentObjects.find(currentObject => currentObject.type === "text");
        return {
            font: found?.font || window.__SELECTED_FONT || "Arial",
            color: found?.color || window.__SELECTED_COLOR_HEX || "#ffffff"
        };
    }
    function getBackBackgroundUrl() {
        const currentVariation = getCurrentVariation();
        if (!currentVariation) {
            return "";
        }
        return currentVariation.bg_back || currentVariation.bg_front || currentVariation.image_url || "";
    }
    function confirmBackSideDesign(unused, callback) {
        if (!hasTwoSides) {
            if (callback) {
                callback();
            }
            return;
        }
        const back = objectsBySide.back || [];
        const flag = !!backPreviewUrl || back.length > 0;
        if (flag) {
            if (callback) {
                callback();
            }
            return;
        }
        const value = window.confirm("Bạn chưa thiết kế mặt sau.\n\nNhấn 'OK' để bỏ qua mặt sau và sang bước tiếp theo.\nNhấn 'Cancel' để quay lại thiết kế mặt sau.");
        if (value) {
            if (!backPreviewUrl) {
                const backBackgroundUrl = getBackBackgroundUrl();
                if (backBackgroundUrl) {
                    backPreviewUrl = backBackgroundUrl;
                    backFullUrl = backBackgroundUrl;
                }
            }
            if (callback) {
                callback();
            }
        } else {
            if (hnUploading) {
                hnUploading.style.display = "none";
            }
            const btnDoneDesign = document.getElementById("btn-done-design");
            if (btnDoneDesign) {
                btnDoneDesign.disabled = false;
            }
            if (currentSide !== "back") {
                switchSide("back");
                document.querySelectorAll(".hn-side-btn").forEach(item => {
                    item.classList.toggle("active", item.dataset.side === "back");
                });
                const currentVariation = getCurrentVariation();
                const variationBackground = getVariationBackground(currentVariation);
                if (variationBackground) {
                    loadBackgroundImage(variationBackground);
                } else {
                    clearBackgroundImage();
                }
                const slotsForCurrentSide = getSlotsForCurrentSide();
                const value2 = Array.isArray(slotsForCurrentSide) && slotsForCurrentSide.length > 0;
                const value3 = value2 && slotsForCurrentSide.some(item => {
                    const is_fixed = item.is_fixed !== undefined ? item.is_fixed : true;
                    return !is_fixed;
                });
                applyFixedTextColor();
                if (value2) {
                    freeDesignControls.style.display = HN_WIZARD.designStyle === "patch" ? "block" : "none";
                    fixedSlotsInterface.style.display = value3 ? "block" : "none";
                    loadTemplateSlots(slotsForCurrentSide);
                    hideTextToolbar();
                } else {
                    freeDesignControls.style.display = "block";
                    fixedSlotsInterface.style.display = "none";
                    hideFixedSlotRows();
                    render();
                }
            }
        }
    }
    function renderDesignSummary() {
        document.getElementById("sum-product").textContent = productName || "—";
        const dl = document.querySelector("#design-summary dl");
        const handler = (arg, arg2) => {
            const dtEl = document.createElement("dt");
            dtEl.className = "dynamic-info";
            dtEl.style.color = "#6c4a36";
            dtEl.textContent = arg;
            const ddEl = document.createElement("dd");
            ddEl.className = "dynamic-info";
            ddEl.innerHTML = arg2;
            dl.appendChild(dtEl);
            dl.appendChild(ddEl);
        };
        dl.querySelectorAll(".dynamic-info").forEach(item => item.remove());
        productAttributes.forEach(productAttribute => {
            const value3 = selectedAttributes[productAttribute.slug] || "—";
            handler(productAttribute.name, value3);
        });
        const value = colorNameByHex;
        const value2 = colorNameByHex;
        let flag = false;
        const list = hasTwoSides ? ["front", "back"] : ["front"];
        list.forEach(item => {
            const list2 = objectsBySide[item] || [];
            if (!list2.length) {
                return;
            }
            const str = item === "front" ? "Mặt trước" : "Mặt sau";
            let num = 1;
            let num2 = 1;
            list2.forEach(item2 => {
                if (item2.type === "text") {
                    flag = true;
                    let fontSlug = item2.fontSlug || Object.keys(fonts).find(key => fonts[key] === item2.font) || item2.font || "N/A";
                    if (fontSlug === "N/A") {
                        fontSlug = item2.font;
                    }
                    const color = (item2.color || "").toLowerCase();
                    const value3 = value[color] || item2.color || "—";
                    const str2 = "<i style=\"display:inline-block;width:12px;height:12px;border-radius:50%;border:1px solid rgba(0,0,0,.18);background:" + item2.color + ";vertical-align:-2px;margin-left:6px;\"></i>";
                    handler(str + " – Text " + num + " (Nội dung)", item2.text);
                    handler(str + " – Text " + num + " (Font)", fontSlug);
                    handler(str + " – Text " + num + " (Màu)", value3 + " " + str2);
                    num++;
                } else if (item2.type === "image") {
                    flag = true;
                    if (item2.isVariationGraphic) {
                        handler("Họa tiết nền mác", item2.originalTitle || "Graphic");
                        return;
                    }
                    if (item2.is_fixed) {
                        if (item2.uploadUrl) {
                            handler("Ảnh slot " + item2.fixed_id, "<a href=\"" + item2.uploadUrl + "\" target=\"_blank\" rel=\"noopener\" data-elementor-open-lightbox=\"no\">Xem ảnh đã upload</a>");
                        }
                        return;
                    }
                    const originalTitle = item2.originalTitle || "Icon";
                    const color = item2.color || "#ffffff";
                    handler("Icon " + num2 + " (Tên)", originalTitle);
                    if (item2.isSvg && iconsColorable) {
                        const value3 = (color || "").toLowerCase();
                        const value4 = value2[value3] || color;
                        const str2 = "<i style=\"display:inline-block;width:12px;height:12px;border-radius:50%;border:1px solid rgba(0,0,0,.18);background:" + color + ";vertical-align:-2px;margin-left:6px;\"></i>";
                        handler("Icon " + num2 + " (Màu)", value4 + " " + str2);
                    }
                    if (item2.uploadUrl && !item2.is_fixed) {
                        handler("Ảnh upload " + num2, "<a href=\"" + item2.uploadUrl + "\" \n\t\t\t\t\t\t\ttarget=\"_blank\" \n\t\t\t\t\t\t\trel=\"noopener\"\n\t\t\t\t\t\t\tdata-elementor-open-lightbox=\"no\">\n\t\t\t\t\t\t\tXem ảnh đã upload\n\t\t\t\t\t\t</a>");
                    }
                    num2++;
                }
            });
        });
        if (!flag) {
            const dtEl = document.createElement("dt");
            dtEl.className = "dynamic-info";
            dtEl.style.color = "#6c4a36";
            dtEl.textContent = "Thiết kế";
            const ddEl = document.createElement("dd");
            ddEl.className = "dynamic-info";
            ddEl.textContent = "Không có text/icon";
            dl.appendChild(dtEl);
            dl.appendChild(ddEl);
        }
        const iconPricing = getExtraIconPricing();
        if (iconPricing.extraCount > 0 && iconPricing.extraFee > 0) {
            handler("Phụ thu thêm icon", "+" + iconPricing.extraCount + " icon (+" + formatVnd(iconPricing.extraFee) + ")");
            const currentVar = getCurrentVariation();
            if (currentVar && Number(currentVar.price) > 0) {
                handler("Tổng tạm tính", "<strong>" + formatVnd(Number(currentVar.price) + iconPricing.extraFee) + "</strong>");
            }
        }
    }
    function showTooltip(el, message, duration = 2500) {
        if (!el) {
            return;
        }
        const parentElement = el.parentElement;
        if (getComputedStyle(parentElement).position === "static") {
            parentElement.style.position = "relative";
        }
        if (el._hnTooltip) {
            el._hnTooltip.remove();
        }
        const divEl = document.createElement("div");
        divEl.className = "hn-tooltip";
        divEl.textContent = message;
        parentElement.appendChild(divEl);
        requestAnimationFrame(() => {
            divEl.classList.add("show");
        });
        el.classList.add("hn-shake");
        setTimeout(() => el.classList.remove("hn-shake"), 400);
        setTimeout(() => {
            divEl.classList.remove("show");
            setTimeout(() => divEl.remove(), 200);
        }, duration);
        el._hnTooltip = divEl;
    }
    function exportAndUploadDesign(callback, callback2) {
        const list = [];
        currentObjects.forEach(currentObject => {
            if (currentObject.type === "text" && currentObject.font && !list.includes(currentObject.font)) {
                list.push(currentObject.font);
            }
        });
        const list2 = [];
        const mapped = list.map(item => {
            return document.fonts.load("1em \"" + item + "\"").then(() => {
                const flag = Object.keys(fonts).some(key => fonts[key] === item && fonts[key] !== key);
                if (!flag && !document.fonts.check("1em \"" + item + "\"")) {
                    list2.push(item);
                }
            }).catch(err => {
                console.warn("Lỗi tải font khi export:", item, err);
                list2.push(item);
            });
        });
        Promise.all(mapped).then(() => {
            if (list2.length > 0) {
                alert("Lỗi: Hệ thống không thể tải font chữ [" + list2.join(", ") + "].\nVui lòng kiểm tra kết nối mạng hoặc thử tắt trình chặn quảng cáo (nếu có) rồi bấm hoàn thành lại.\nThiết kế không thể lưu nếu chưa tải xong font chữ chuẩn.");
                if (callback2) {
                    callback2();
                }
                return;
            }
            render();
            const productCanvas2 = document.getElementById("product-canvas");
            const ctx2 = productCanvas2.getContext("2d");
            ctx2.imageSmoothingEnabled = true;
            try {
                ctx2.imageSmoothingQuality = "high";
            } catch (err) { }
            objectsBySide[currentSide] = currentObjects;
            selectedObject = null;
            hideTextToolbar();
            const list3 = currentObjects;
            const filtered = list3.filter(item => {
                if (item.type === "image") {
                    if (item.fixed_id != null) {
                        if (item.is_fixed) {
                            return true;
                        } else {
                            return !!item.userImg;
                        }
                    }
                }
                return true;
            });
            currentObjects = filtered;
            const num = 2;
            const width = productCanvas2.width;
            const height = productCanvas2.height;
            const width2 = productCanvas2.style.width;
            const height2 = productCanvas2.style.height;
            isExporting = true;
            exportScale = num;
            resizeCanvas();
            render();
            const finishExport = (arg, arg2) => {
                isExporting = false;
                currentObjects = list3;
                objectsBySide[currentSide] = currentObjects;
                exportScale = 1;
                productCanvas2.width = width;
                productCanvas2.height = height;
                productCanvas2.style.width = width2;
                productCanvas2.style.height = height2;
                const devicePixelRatio = window.devicePixelRatio || 1;
                const clamped = Math.max(1, Math.min(2.5, viewState?.scale || 1));
                const product = devicePixelRatio * clamped * (exportScale || 1);
                ctx2.setTransform(product, 0, 0, product, 0, 0);
                render();
                const uploadDesignBlob = () => {
                    const formData = new FormData();
                    formData.append("action", "upload_canvas_image");
                    formData.append("_wpnonce", uploadNonce);
                    formData.append("canvas_image", arg, "design-" + Date.now() + ".png");
                    fetch(ajaxUrl, {
                        method: "POST",
                        body: formData
                    }).then(res => res.ok ? res.json() : Promise.reject(new Error("HTTP " + res.status))).then(res => {
                        if (!res || !res.success) {
                            alert("Upload thất bại! " + (res?.msg || "Không có thông tin lỗi."));
                            if (callback2) {
                                callback2();
                            }
                            return;
                        }
                        const url = res.url || "";
                        const link = res.link || url;
                        if (currentSide === "front") {
                            frontPreviewUrl = url;
                            frontFullUrl = link;
                        } else {
                            backPreviewUrl = url;
                            backFullUrl = link;
                        }
                        finalDesignUrl = url;
                        if (callback) {
                            callback();
                        }
                    }).catch(err => {
                        alert("Có lỗi khi upload canvas: " + (err.message || "Lỗi không xác định"));
                        if (callback2) {
                            callback2();
                        }
                    });
                };
                if (HN_WIZARD.designStyle === "patch" && arg2) {
                    const formData = new FormData();
                    formData.append("action", "upload_canvas_image");
                    formData.append("_wpnonce", uploadNonce);
                    formData.append("canvas_image", arg2, "patch-" + Date.now() + ".png");
                    fetch(ajaxUrl, {
                        method: "POST",
                        body: formData
                    }).then(res => res.ok ? res.json() : Promise.reject(new Error("HTTP " + res.status))).then(res => {
                        if (res && res.success) {
                            patchPreviewUrl = res.url || "";
                            patchFullUrl = res.link || patchPreviewUrl;
                            const step4PatchImg = document.getElementById("step4-patch-img");
                            const step4PatchLink = document.getElementById("step4-patch-link");
                            if (step4PatchImg) {
                                step4PatchImg.src = patchPreviewUrl;
                                if (step4PatchLink) {
                                    step4PatchLink.href = patchFullUrl || patchPreviewUrl;
                                }
                            }
                        } else {
                            console.warn("[Mira] Upload ảnh chi tiết miếng thêu thất bại, sẽ dùng ảnh tổng hợp làm fallback.", res);
                        }
                        uploadDesignBlob();
                    }).catch(err => {
                        console.warn("Lỗi khi upload patch riêng biệt:", err);
                        uploadDesignBlob();
                    });
                } else {
                    uploadDesignBlob();
                }
            };
            if (HN_WIZARD.designStyle === "patch") {
                const currentVariation = getCurrentVariation();
                const variationBackground = getVariationBackground(currentVariation);
                if (variationBackground) {
                    const img2 = new Image();
                    img2.crossOrigin = "anonymous";
                    img2.onload = function () {
                        const canvasEl = document.createElement("canvas");
                        canvasEl.width = img2.width;
                        canvasEl.height = img2.height;
                        const ctx3 = canvasEl.getContext("2d");
                        ctx3.drawImage(img2, 0, 0);
                        const product = (parseFloat(HN_WIZARD.patchX) || 0) / 100 * img2.width;
                        const product2 = (parseFloat(HN_WIZARD.patchY) || 0) / 100 * img2.height;
                        const product3 = parseFloat(HN_WIZARD.patchW) > 0 ? parseFloat(HN_WIZARD.patchW) / 100 * img2.width : img2.width;
                        const product4 = parseFloat(HN_WIZARD.patchH) > 0 ? parseFloat(HN_WIZARD.patchH) / 100 * img2.height : img2.height;
                        const num2 = parseFloat(HN_WIZARD.patchRatioW) || 0;
                        const num3 = parseFloat(HN_WIZARD.patchRatioH) || 0;
                        const ratio = productCanvas2.width && productCanvas2.height ? productCanvas2.width / productCanvas2.height : num2 > 0 && num3 > 0 ? num2 / num3 : 550 / 300;
                        let value2 = product3;
                        let ratio2 = product3 / ratio;
                        if (ratio2 > product4) {
                            ratio2 = product4;
                            value2 = product4 * ratio;
                        }
                        const sum = product + (product3 - value2) / 2;
                        const sum2 = product2 + (product4 - ratio2) / 2;
                        ctx3.drawImage(productCanvas2, sum, sum2, value2, ratio2);
                        const rounded = num2 > 0 ? Math.round(num2 * 2) : productCanvas2.width || 1100;
                        const rounded2 = num3 > 0 ? Math.round(num3 * 2) : productCanvas2.height || 600;
                        const canvasEl2 = document.createElement("canvas");
                        canvasEl2.width = rounded;
                        canvasEl2.height = rounded2;
                        (function drawContained(context, canvasOrImage, targetW, targetH) {
                            context.imageSmoothingEnabled = true;
                            try {
                                context.imageSmoothingQuality = "high";
                            } catch (err) { }
                            const ratio3 = canvasOrImage.width / canvasOrImage.height;
                            const ratio4 = targetW / targetH;
                            let value4 = targetW;
                            let value5 = targetH;
                            let num4 = 0;
                            let num5 = 0;
                            if (ratio3 > ratio4) {
                                value5 = Math.round(targetW / ratio3);
                                num5 = Math.round((targetH - value5) / 2);
                            } else if (ratio3 < ratio4) {
                                value4 = Math.round(targetH * ratio3);
                                num4 = Math.round((targetW - value4) / 2);
                            }
                            context.drawImage(canvasOrImage, num4, num5, value4, value5);
                        })(canvasEl2.getContext("2d"), productCanvas2, rounded, rounded2);
                        canvasEl2.toBlob(arg => {
                            canvasEl.toBlob(arg2 => {
                                finishExport(arg2, arg);
                            }, "image/png");
                        }, "image/png");
                    };
                    img2.onerror = function () {
                        console.warn("Failed to load background image for overlay, exporting patch canvas directly.");
                        const num2 = parseFloat(HN_WIZARD.patchRatioW) || 0;
                        const num3 = parseFloat(HN_WIZARD.patchRatioH) || 0;
                        const rounded = num2 > 0 ? Math.round(num2 * 2) : productCanvas2.width || 1100;
                        const rounded2 = num3 > 0 ? Math.round(num3 * 2) : productCanvas2.height || 600;
                        const canvasEl = document.createElement("canvas");
                        canvasEl.width = rounded;
                        canvasEl.height = rounded2;
                        (function drawContained(context, canvasOrImage, targetW, targetH) {
                            context.imageSmoothingEnabled = true;
                            try {
                                context.imageSmoothingQuality = "high";
                            } catch (err) { }
                            const ratio = canvasOrImage.width / canvasOrImage.height;
                            const ratio2 = targetW / targetH;
                            let value3 = targetW;
                            let value4 = targetH;
                            let num4 = 0;
                            let num5 = 0;
                            if (ratio > ratio2) {
                                value4 = Math.round(targetW / ratio);
                                num5 = Math.round((targetH - value4) / 2);
                            } else if (ratio < ratio2) {
                                value3 = Math.round(targetH * ratio);
                                num4 = Math.round((targetW - value3) / 2);
                            }
                            context.drawImage(canvasOrImage, num4, num5, value3, value4);
                        })(canvasEl.getContext("2d"), productCanvas2, rounded, rounded2);
                        productCanvas2.toBlob(arg => {
                            canvasEl.toBlob(arg2 => {
                                finishExport(arg, arg2);
                            }, "image/png");
                        }, "image/png");
                    };
                    let value = variationBackground;
                    if (value && value.indexOf("data:") !== 0) {
                        value += (value.indexOf("?") >= 0 ? "&" : "?") + "cors_cb=" + new Date().getTime();
                    }
                    img2.src = value;
                } else {
                    const num2 = parseFloat(HN_WIZARD.patchRatioW) || 0;
                    const num3 = parseFloat(HN_WIZARD.patchRatioH) || 0;
                    const rounded = num2 > 0 ? Math.round(num2 * 2) : productCanvas2.width || 1100;
                    const rounded2 = num3 > 0 ? Math.round(num3 * 2) : productCanvas2.height || 600;
                    const canvasEl = document.createElement("canvas");
                    canvasEl.width = rounded;
                    canvasEl.height = rounded2;
                    (function drawContained(context, canvasOrImage, targetW, targetH) {
                        context.imageSmoothingEnabled = true;
                        try {
                            context.imageSmoothingQuality = "high";
                        } catch (err) { }
                        const ratio = canvasOrImage.width / canvasOrImage.height;
                        const ratio2 = targetW / targetH;
                        let value2 = targetW;
                        let value3 = targetH;
                        let num4 = 0;
                        let num5 = 0;
                        if (ratio > ratio2) {
                            value3 = Math.round(targetW / ratio);
                            num5 = Math.round((targetH - value3) / 2);
                        } else if (ratio < ratio2) {
                            value2 = Math.round(targetH * ratio);
                            num4 = Math.round((targetW - value2) / 2);
                        }
                        context.drawImage(canvasOrImage, num4, num5, value2, value3);
                    })(canvasEl.getContext("2d"), productCanvas2, rounded, rounded2);
                    productCanvas2.toBlob(arg => {
                        canvasEl.toBlob(arg2 => {
                            finishExport(arg, arg2);
                        }, "image/png");
                    }, "image/png");
                }
            } else {
                productCanvas2.toBlob(arg => {
                    finishExport(arg, null);
                }, "image/png");
            }
        });
    }
    document.getElementById("btn-done-design").onclick = function () {
        const doneButton = this;
        resetView();
        selectedObject = null;
        hideTextToolbar();
        render();
        function isSideUntouched(side2) {
            if (side2 === currentSide) {
                objectsBySide[currentSide] = currentObjects;
            }
            const list = objectsBySide[side2] || [];
            const currentVariation = getCurrentVariation();
            let list2 = [];
            if (currentVariation) {
                list2 = side2 === "front" ? Array.isArray(currentVariation.slots_front) ? currentVariation.slots_front : [] : Array.isArray(currentVariation.slots_back) ? currentVariation.slots_back : [];
            }
            const filtered = list.filter(item => item.is_fixed === true && !item.isVariationGraphic);
            if (filtered.length === 0) {
                return list.length === 0;
            }
            const flag = filtered.some(item => {
                if (item.type === "text") {
                    const found = list2.find(item2 => String(item2.slot_id) === String(item.fixed_id));
                    const text_content = (found ? found.text_content || "Nội dung" : "Nội dung").trim();
                    return item.text.trim() !== "" && item.text.trim() !== text_content;
                }
                if (item.type === "image") {
                    return !!item.userImg;
                }
                return false;
            });
            return !flag;
        }
        function switchToSide(side2, callback) {
            if (currentSide === side2) {
                if (callback) {
                    callback();
                }
                return;
            }
            switchSide(side2);
            document.querySelectorAll(".hn-side-btn").forEach(item => {
                item.classList.toggle("active", item.dataset.side === side2);
            });
            const slotsForCurrentSide = getSlotsForCurrentSide();
            const value = Array.isArray(slotsForCurrentSide) && slotsForCurrentSide.length > 0;
            const value2 = value && slotsForCurrentSide.some(item => {
                const is_fixed = item.is_fixed !== undefined ? item.is_fixed : true;
                return !is_fixed;
            });
            applyFixedTextColor();
            if (value) {
                if (freeDesignControls) {
                    freeDesignControls.style.display = HN_WIZARD.designStyle === "patch" ? "block" : "none";
                }
                if (fixedSlotsInterface) {
                    fixedSlotsInterface.style.display = value2 ? "block" : "none";
                }
                loadTemplateSlots(slotsForCurrentSide);
            } else {
                if (freeDesignControls) {
                    freeDesignControls.style.display = "block";
                }
                if (fixedSlotsInterface) {
                    fixedSlotsInterface.style.display = "none";
                }
                hideFixedSlotRows();
            }
            const currentVariation = getCurrentVariation();
            const variationBackground = getVariationBackground(currentVariation);
            if (variationBackground) {
                loadBackgroundImage(variationBackground, () => {
                    render();
                    if (callback) {
                        callback();
                    }
                });
            } else {
                clearBackgroundImage();
                render();
                if (callback) {
                    callback();
                }
            }
        }
        if (isSideUntouched("front")) {
            showTooltip(doneButton, "Mặt TRƯỚC: Vui lòng nhập nội dung hoặc tải ảnh vào ô thiết kế");
            switchToSide("front");
            return;
        }
        if (hasTwoSides && isSideUntouched("back")) {
            showTooltip(doneButton, "Mặt SAU: Vui lòng nhập nội dung hoặc tải ảnh vào ô thiết kế");
            switchToSide("back");
            return;
        }
        doneButton.disabled = true;
        if (hnUploading) {
            hnUploading.style.display = "flex";
        }
        const originalSide = currentSide;
        const otherSide = hasTwoSides ? currentSide === "front" ? "back" : "front" : null;
        function onDesignUploaded() {
            const currentVariation = getCurrentVariation();
            if (hasTwoSides && currentVariation) {
                if (!frontPreviewUrl) {
                    const bg_front = currentVariation.bg_front || currentVariation.image_url || "";
                    frontPreviewUrl = bg_front;
                    frontFullUrl = bg_front;
                }
                if (!backPreviewUrl) {
                    const bg_back = currentVariation.bg_back || currentVariation.bg_front || currentVariation.image_url || "";
                    backPreviewUrl = bg_back;
                    backFullUrl = bg_back;
                }
            }
            if (currentSide !== originalSide) {
                switchToSide(originalSide);
            }
            if (hnUploading) {
                hnUploading.style.display = "none";
            }
            doneButton.disabled = false;
            renderDesignSummary();
            updateStep4Images();
            goToStep(4);
        }
        function onDesignUploadFailed() {
            alert("Lỗi upload thiết kế. Vui lòng thử lại.");
            if (hnUploading) {
                hnUploading.style.display = "none";
            }
            doneButton.disabled = false;
        }
        exportAndUploadDesign(function () {
            if (!hasTwoSides || !otherSide) {
                onDesignUploaded();
                return;
            }
            const flag = otherSide === "front" ? !!frontPreviewUrl : !!backPreviewUrl;
            if (flag) {
                onDesignUploaded();
                return;
            }
            switchToSide(otherSide, function () {
                exportAndUploadDesign(onDesignUploaded, onDesignUploadFailed);
            });
        }, onDesignUploadFailed);
    };
    resizeCanvas();
    render();
    updateProgress(1);
    const btnAddToCartOnly = document.getElementById("btn-add-to-cart-only");
    const btnAddToCartAndCheckout = document.getElementById("btn-add-to-cart-and-checkout");
    function toTitleCase(str) {
        return str.toLowerCase().replace(/\b[a-z]/g, function (arg) {
            return arg.toUpperCase();
        });
    }
    const colorTextHexMap = HN_WIZARD.colorTextHexMap || {};
    const colorNameByHexLower = Object.entries(colorTextHexMap).reduce((arg, [arg2, str]) => {
        arg[str.toLowerCase()] = arg2;
        return arg;
    }, {});
    const DESIGN_MASK_URL = window.DESIGN_MASK_URL;
    let maskCanvas = null;
    let maskCtx = null;
    let hasDesignMask = false;
    let maskBounds = null;
    let maskCenter = null;
    const maskPadding = 22;
    function rotatePoint(px, py, cx, cy, angleDeg2) {
        const angleRad = angleDeg2 * Math.PI / 180;
        const cos = Math.cos(angleRad);
        const sin = Math.sin(angleRad);
        const diff = px - cx;
        const diff2 = py - cy;
        return {
            x: cx + diff * cos - diff2 * sin,
            y: cy + diff * sin + diff2 * cos
        };
    }
    if (DESIGN_MASK_URL) {
        maskCanvas = document.createElement("canvas");
        maskCtx = maskCanvas.getContext("2d");
        const img2 = new Image();
        img2.crossOrigin = "anonymous";
        img2.onload = function () {
            const num = 520;
            const ratio = img2.width / img2.height;
            const rounded = Math.round(num / ratio);
            maskCanvas.width = num;
            maskCanvas.height = rounded;
            maskCtx.drawImage(img2, 0, 0, num, rounded);
            hasDesignMask = true;
            const num2 = 50;
            const data = maskCtx.getImageData(0, 0, num, rounded).data;
            let value2 = num;
            let value3 = -1;
            let value4 = rounded;
            let value5 = -1;
            for (let num3 = 0; num3 < rounded; num3++) {
                for (let num4 = 0; num4 < num; num4++) {
                    const product = (num3 * num + num4) * 4;
                    const value6 = data[product + 3];
                    if (value6 > num2) {
                        if (num4 < value2) {
                            value2 = num4;
                        }
                        if (num4 > value3) {
                            value3 = num4;
                        }
                        if (num3 < value4) {
                            value4 = num3;
                        }
                        if (num3 > value5) {
                            value5 = num3;
                        }
                    }
                }
            }
            if (value3 >= value2 && value5 >= value4) {
                maskBounds = {
                    x: value2,
                    y: value4,
                    w: value3 - value2,
                    h: value5 - value4
                };
                maskCenter = {
                    x: maskBounds.x + maskBounds.w / 2,
                    y: maskBounds.y + maskBounds.h / 2
                };
            } else {
                maskBounds = null;
                maskCenter = null;
            }
            resizeCanvas();
            console.log("Design Mask Loaded & Initialized.");
        };
        let value = DESIGN_MASK_URL;
        if (value && value.indexOf("data:") !== 0) {
            value += (value.indexOf("?") >= 0 ? "&" : "?") + "cors_cb=" + new Date().getTime();
        }
        img2.src = value;
    }
    function isPointInsideMask(x2, y2) {
        if (!hasDesignMask) {
            return true;
        }
        const num = 50;
        if (x2 < 0 || y2 < 0 || x2 >= maskCanvas.width || y2 >= maskCanvas.height) {
            return false;
        }
        try {
            const data = maskCtx.getImageData(x2, y2, 1, 1).data;
            const value = data[3];
            return value > num;
        } catch (err) {
            return true;
        }
    }
    function isObjectInsideMask(obj, x2, y2) {
        if (!hasDesignMask) {
            return true;
        }
        let w;
        let h;
        if (obj.type === "image") {
            w = obj.w;
            h = obj.h;
        } else {
            const measureText2 = measureText(obj);
            w = measureText2.w;
            h = measureText2.h;
        }
        const sum = x2 + w / 2;
        const sum2 = y2 + h / 2;
        const list = [{
            x: x2,
            y: y2
        }, {
            x: x2 + w,
            y: y2
        }, {
            x: x2,
            y: y2 + h
        }, {
            x: x2 + w,
            y: y2 + h
        }, {
            x: sum,
            y: sum2
        }];
        for (const rect of list) {
            const rotatePoint2 = rotatePoint(rect.x, rect.y, sum, sum2, obj.angle || 0);
            if (!isPointInsideMask(rotatePoint2.x, rotatePoint2.y)) {
                return false;
            }
        }
        return true;
    }
    function addToCart(goToCheckout) {
        if (!selectedVariationId) {
            alert("Lỗi: Không tìm thấy biến thể sản phẩm. Vui lòng quay lại Bước 2.");
            goToStep(2);
            return;
        }
        if (!finalDesignUrl) {
            const step3DesignedImg2 = document.getElementById("step3-designed-img");
            if (step3DesignedImg2?.src && step3DesignedImg2.src.startsWith("http")) {
                finalDesignUrl = step3DesignedImg2.src;
            } else {
                alert("Lỗi: Không tìm thấy ảnh thiết kế. Vui lòng quay lại Bước 3.");
                goToStep(3);
                return;
            }
        }
        const el = goToCheckout ? btnAddToCartAndCheckout : btnAddToCartOnly;
        el.disabled = true;
        el.textContent = "Đang thêm vào giỏ...";
        const formData = new FormData();
        formData.append("action", "hn_ajax_add_to_cart");
        formData.append("product_id", variableProductId);
        formData.append("variation_id", selectedVariationId);
        formData.append("quantity", 1);
        formData.append("_custom_design_url", finalDesignUrl || "");
        formData.append("_custom_design_front_url", frontPreviewUrl || "");
        formData.append("_custom_design_back_url", backPreviewUrl || "");
        const value = patchPreviewUrl || (typeof HN_WIZARD !== "undefined" && HN_WIZARD.designStyle === "patch" ? finalDesignUrl : "") || "";
        formData.append("_custom_design_patch_url", value);
        for (const str in lastSelectedAttributes) {
            if (lastSelectedAttributes.hasOwnProperty(str) && str.startsWith("pa_")) {
                formData.append("_custom_" + str, lastSelectedAttributes[str] || "—");
            }
        }
        let designData = {};
        let textCounter = 1;
        let iconCounter = 1;
        const fonts2 = typeof HN_WIZARD !== "undefined" ? HN_WIZARD.fonts || {} : window.MIRA_FONTS || {};
        const colorTextFromPHP = typeof HN_WIZARD !== "undefined" ? HN_WIZARD.colorTextFromPHP || colorTextPalette : colorTextPalette;
        const iconsColorable2 = typeof HN_WIZARD !== "undefined" ? HN_WIZARD.iconsColorable || HN_WIZARD.designStyle === "patch" || false : window.HN_ICONS_COLORABLE || false;
        const value2 = Object.entries(colorTextHexMap).reduce((arg2, [arg3, str]) => {
            arg2[str.toLowerCase()] = arg3;
            return arg2;
        }, {});
        const value3 = colorNameByHex;
        currentObjects.forEach(currentObject => {
            if (currentObject.type === "text") {
                const fontSlug = currentObject.fontSlug || Object.keys(fonts2).find(key => fonts2[key] === currentObject.font) || currentObject.font || "N/A";
                const color = (currentObject.color || "#ffffff").toLowerCase();
                const value4 = colorNameByHex[color] || currentObject.color;
                designData["Text " + textCounter + " (Nội dung)"] = currentObject.text;
                designData["Text " + textCounter + " (Font)"] = fontSlug;
                designData["Text " + textCounter + " (Màu)"] = value4;
                textCounter++;
            } else if (currentObject.type === "image") {
                if (currentObject.isVariationGraphic) {
                    designData["Họa tiết nền mác"] = currentObject.originalTitle || "Graphic";
                    return;
                }
                if (currentObject.is_fixed) {
                    if (currentObject.uploadUrl) {
                        designData["Ảnh slot " + currentObject.fixed_id + " (URL)"] = currentObject.uploadUrl;
                    }
                    return;
                }
                const originalTitle = currentObject.originalTitle || "Icon";
                designData["Icon " + iconCounter + " (Tên)"] = originalTitle;
                if (iconsColorable2 && currentObject.isSvg) {
                    const color = (currentObject.color || "#ffffff").toLowerCase();
                    const value4 = value3[color] || color;
                    designData["Icon " + iconCounter + " (Màu)"] = value4;
                }
                if (currentObject.uploadUrl && !currentObject.is_fixed) {
                    designData["Ảnh upload " + iconCounter + " (URL)"] = currentObject.uploadUrl;
                }
                iconCounter++;
            }
        });
        const iconPricing = getExtraIconPricing();
        formData.append("_custom_total_icon_count", String(iconPricing.totalIcons));
        formData.append("_custom_extra_icon_count", String(iconPricing.extraCount));
        if (Object.keys(designData).length > 0) {
            formData.append("_custom_design_data_json", JSON.stringify(designData));
        }
        fetch(ajaxUrl, {
            method: "POST",
            body: formData
        }).then(res => res.json()).then(res => {
            if (res.success) {
                if (goToCheckout) {
                    window.location.href = checkoutUrl;
                } else {
                    window.location.href = cartUrl;
                }
            } else {
                alert("Lỗi khi thêm vào giỏ: " + (res.data?.message || "Lỗi không xác định. Vui lòng tải lại trang."));
                el.disabled = false;
                el.textContent = goToCheckout ? "Thêm vào giỏ & Thanh toán" : "Thêm vào giỏ hàng";
            }
        }).catch(err => {
            console.error("Lỗi Fetch AJAX:", err);
            alert("Lỗi nghiêm trọng khi thêm vào giỏ. Vui lòng tải lại trang.");
            el.disabled = false;
            el.textContent = goToCheckout ? "Thêm vào giỏ & Thanh toán" : "Thêm vào giỏ hàng";
        });
    }
    if (btnAddToCartAndCheckout) {
        btnAddToCartAndCheckout.onclick = function () {
            addToCart(true);
        };
    } else {
        console.error("KHÔNG TÌM THẤY NÚT #btn-add-to-cart-and-checkout!");
    }
    if (btnAddToCartOnly) {
        btnAddToCartOnly.onclick = function () {
            addToCart(false);
        };
    } else {
        console.error("KHÔNG TÌM THẤY NÚT #btn-add-to-cart-only!");
    }
    function initPanelSync() {
        const setupPanelSync = () => {
            console.log("Initializing HN Wizard Panel Sync...");
            const panelAddText = document.getElementById("panel-add-text");
            const txtInputPanel = document.getElementById("txt-input-panel");
            const txtInput = document.getElementById("txt-input");
            if (!panelAddText) {
                console.error("DEBUG: pAddText (#panel-add-text) NOT FOUND");
            }
            if (panelAddText) {
                panelAddText.addEventListener("click", e => {
                    e.preventDefault();
                    if (txtInputPanel && txtInput) {
                        txtInput.value = txtInputPanel.value;
                    }
                    if (typeof addOrUpdateText === "function") {
                        addOrUpdateText();
                    } else {
                        console.error("Core function coreAddText not found");
                        const btnAddText = document.getElementById("btn-add-text");
                        if (btnAddText) {
                            btnAddText.click();
                        }
                    }
                    setTimeout(() => {
                        if (txtInput.value === "" && txtInputPanel) {
                            txtInputPanel.value = "";
                        }
                    }, 50);
                });
            }
            const panelAddIcon = document.getElementById("panel-add-icon");
            if (panelAddIcon) {
                panelAddIcon.addEventListener("click", e => {
                    e.preventDefault();
                    console.log("Direct Call openModal...");
                    if (typeof openImageSourceModal === "function") {
                        openImageSourceModal();
                    } else {
                        console.error("Core function openModal not found");
                        const btnOpenImageSource2 = document.getElementById("btn-open-image-source");
                        if (btnOpenImageSource2) {
                            btnOpenImageSource2.click();
                        }
                    }
                });
            }
            if (txtInputPanel && txtInput) {
                txtInputPanel.addEventListener("input", function () {
                    txtInput.value = this.value;
                    txtInput.dispatchEvent(new Event("input", {
                        bubbles: true
                    }));
                });
                const mutationObserver = new MutationObserver(() => {
                    if (txtInputPanel.value !== txtInput.value) {
                        txtInputPanel.value = txtInput.value;
                    }
                });
                mutationObserver.observe(txtInput, {
                    attributes: true,
                    childList: true,
                    subtree: true
                });
                txtInput.addEventListener("change", () => {
                    if (txtInputPanel.value !== txtInput.value) {
                        txtInputPanel.value = txtInput.value;
                    }
                });
                const btnAddText = document.getElementById("btn-add-text");
                if (btnAddText && panelAddText) {
                    const mutationObserver2 = new MutationObserver(() => {
                        panelAddText.textContent = btnAddText.textContent;
                        setTimeout(() => {
                            if (txtInput.value && txtInputPanel.value !== txtInput.value) {
                                txtInputPanel.value = txtInput.value;
                            }
                        }, 50);
                    });
                    mutationObserver2.observe(btnAddText, {
                        childList: true,
                        characterData: true,
                        subtree: true,
                        attributes: true
                    });
                }
            }
            const panelDeleteBtn = document.getElementById("panel-delete-btn");
            const tbDelete2 = document.getElementById("tb-delete");
            if (panelDeleteBtn && tbDelete2) {
                panelDeleteBtn.addEventListener("click", e => {
                    e.preventDefault();
                    tbDelete2.click();
                });
            }
            const panelFontTrigger = document.getElementById("panel-font-trigger");
            const tbFontTrigger2 = document.getElementById("tb-font-trigger");
            if (panelFontTrigger && tbFontTrigger2) {
                panelFontTrigger.addEventListener("click", e => {
                    e.preventDefault();
                    const textToolbar3 = document.getElementById("text-toolbar");
                    if (textToolbar3) {
                        textToolbar3.style.display = "block";
                        textToolbar3.style.maxHeight = "0";
                        textToolbar3.style.padding = "0";
                        textToolbar3.style.border = "none";
                        textToolbar3.style.overflow = "visible";
                    }
                    tbFontTrigger2.click();
                });
            }
            const panelColorGrid = document.getElementById("panel-color-grid");
            if (panelColorGrid) {
                panelColorGrid.addEventListener("click", e => {
                    const closestEl = e.target.closest(".panel-color-item");
                    if (closestEl) {
                        const hex = closestEl.dataset.hex;
                        window.__SELECTED_COLOR_HEX = hex;
                        const tbColorDot = document.getElementById("tb-color-dot");
                        if (tbColorDot) {
                            tbColorDot.style.background = hex;
                        }
                        const tbIconColorDot = document.getElementById("tb-icon-color-dot");
                        if (tbIconColorDot) {
                            tbIconColorDot.style.background = hex;
                        }
                        if (HN_WIZARD.designStyle === "patch") {
                            currentObjects.forEach(currentObject => {
                                if (currentObject.type === "text") {
                                    currentObject.color = hex;
                                } else if (currentObject.type === "image" && currentObject.isSvg && currentObject.svgText) {
                                    currentObject.color = hex;
                                    recolorSvgObject(currentObject, hex);
                                }
                            });
                            render();
                        } else if (selectedObject) {
                            if (selectedObject.type === "text") {
                                selectedObject.color = hex;
                                render();
                            } else if (selectedObject.type === "image") {
                                if (selectedObject.isSvg && !canUseIconColor(hex, selectedObject)) {
                                    alert("Mỗi sản phẩm chỉ được chọn tối đa 2 màu cho icon.");
                                    return;
                                }
                                console.log("Directly applying color to Icon:", selectedObject, hex);
                                selectedObject.color = hex;
                                if (selectedObject.isSvg && selectedObject.svgText) {
                                    try {
                                        const dOMParser = new DOMParser();
                                        const value = dOMParser.parseFromString(selectedObject.svgText, "image/svg+xml");
                                        const documentElement = value.documentElement;
                                        const els3 = documentElement.querySelectorAll("path, rect, circle, ellipse, polygon, polyline, text, g");
                                        els3.forEach(item => {
                                            const closestEl2 = item.closest("[id=\"dont\"]");
                                            if (!closestEl2) {
                                                if (item.getAttribute("fill") !== "none") {
                                                    item.setAttribute("fill", hex);
                                                }
                                            }
                                        });
                                        const xMLSerializer = new XMLSerializer();
                                        const value2 = xMLSerializer.serializeToString(documentElement);
                                        const str = "data:image/svg+xml;base64," + btoa(value2);
                                        const img2 = new Image();
                                        img2.crossOrigin = "anonymous";
                                        img2.onload = () => {
                                            selectedObject.img = img2;
                                            render();
                                            if (selectedObject && selectedObject.type === "text") {
                                                showTextToolbar(selectedObject);
                                            } else {
                                                const textToolbar3 = document.getElementById("text-toolbar");
                                                if (textToolbar3 && textToolbar3.classList.contains("hn-docked")) {
                                                    textToolbar3.style.setProperty("display", "none", "important");
                                                }
                                            }
                                        };
                                        img2.src = str;
                                    } catch (err) {
                                        console.error("Direct SVG Recolor Failed:", err);
                                        render();
                                    }
                                } else {
                                    render();
                                }
                            }
                        }
                    }
                });
            }
            const panelTextSize = document.getElementById("panel-text-size");
            if (panelTextSize) {
                panelTextSize.addEventListener("input", function () {
                    const num = parseInt(this.value, 10);
                    if (selectedObject && selectedObject.type === "text" && num > 0) {
                        selectedObject.size = num;
                        render();
                    }
                });
            }
            const textToolbar2 = document.getElementById("text-toolbar");
            const sectionColors = document.querySelector(".panel-section.section-colors");
            const hnStaticPanelWrap = document.getElementById("hn-static-panel-wrap");
            const isStaticPanelVisible = hnStaticPanelWrap && hnStaticPanelWrap.style.display !== "none" && window.getComputedStyle(hnStaticPanelWrap).display !== "none";
            if (textToolbar2 && sectionColors && isStaticPanelVisible) {
                sectionColors.parentNode.insertBefore(textToolbar2, sectionColors);
                textToolbar2.style.position = "relative";
                textToolbar2.style.width = "100%";
                textToolbar2.style.marginTop = "10px";
                textToolbar2.style.marginBottom = "15px";
                textToolbar2.style.transform = "none";
                textToolbar2.style.boxShadow = "none";
                textToolbar2.style.background = "transparent";
                textToolbar2.style.zIndex = "90";
                textToolbar2.classList.add("hn-docked");
                const dockStylesId = "hn-dock-styles";
                if (!document.getElementById(dockStylesId)) {
                    const styleEl = document.createElement("style");
                    styleEl.id = dockStylesId;
                    styleEl.innerHTML = "\n                        #text-toolbar.hn-docked #tb-color-trigger,\n                        #text-toolbar.hn-docked #tb-delete,\n                        #text-toolbar.hn-docked #tb-close,\n                        #text-toolbar.hn-docked #tb-icon-color-trigger {\n                            display: none !important;\n                        }\n                        #text-toolbar.hn-docked .tb-row {\n                            gap: 15px !important;\n                        }\n                    ";
                    document.head.appendChild(styleEl);
                }
                const fixPopoverPositions = () => {
                    const els3 = textToolbar2.querySelectorAll(".tb-popover");
                    els3.forEach(item => {
                        item.style.position = "absolute";
                        item.style.top = "100%";
                        item.style.left = "0";
                        item.style.right = "0";
                        item.style.width = "100%";
                        item.style.transform = "none";
                        item.style.marginTop = "4px";
                        item.style.zIndex = "100";
                    });
                };
                fixPopoverPositions();
                const mutationObserver = new MutationObserver(list => {
                    list.forEach(item => {
                        if (item.type === "attributes" && item.attributeName === "style") {
                            if (textToolbar2.style.position === "absolute") {
                                textToolbar2.style.position = "relative";
                                textToolbar2.style.transform = "none";
                                textToolbar2.style.left = "auto";
                                textToolbar2.style.top = "auto";
                            }
                            const __MIR_SELECTED = window.__MIR_SELECTED && window.__MIR_SELECTED.type === "image" || selectedObject && selectedObject.type === "image";
                            const __MIR_SELECTED2 = window.__MIR_SELECTED && window.__MIR_SELECTED.type === "text" || selectedObject && selectedObject.type === "text";
                            if (__MIR_SELECTED) {
                                textToolbar2.style.setProperty("display", "none", "important");
                            } else if (__MIR_SELECTED2) {
                                if (textToolbar2.style.display === "none") {
                                    textToolbar2.style.display = "block";
                                }
                            } else {
                                textToolbar2.style.display = "none";
                            }
                            fixPopoverPositions();
                        }
                    });
                });
                mutationObserver.observe(textToolbar2, {
                    attributes: true,
                    attributeFilter: ["style"]
                });
                const el = textToolbar2.querySelector(".tb-row");
                if (el) {
                    el.style.display = "flex";
                    el.style.justifyContent = "center";
                    el.style.width = "100%";
                }
                textToolbar2.style.pointerEvents = "auto";
            }
        };
        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", setupPanelSync);
        } else {
            setupPanelSync();
        }
    }
    initPanelSync();
    function setupImageSourceVisibility() {
        const variationTermText = (HN_WIZARD.variationTermText || "Text").trim().toLowerCase();
        function updateImageSourceVisibility() {
            const selectedList = document.querySelectorAll(".options-grid .opt.selected");
            let hasTextOnlyOption = false;
            selectedList.forEach(item => {
                const textContent = (item.textContent || item.dataset.value || "").trim().toLowerCase();
                if (textContent === variationTermText) {
                    hasTextOnlyOption = true;
                }
            });
            const btnOpenImageSource2 = document.getElementById("btn-open-image-source");
            const panelAddIcon = document.getElementById("panel-add-icon");
            if (hasTextOnlyOption) {
                if (btnOpenImageSource2) {
                    btnOpenImageSource2.style.display = "none";
                }
                if (panelAddIcon) {
                    panelAddIcon.style.display = "none";
                }
            } else {
                if (btnOpenImageSource2) {
                    btnOpenImageSource2.style.display = "";
                }
                if (panelAddIcon) {
                    panelAddIcon.style.display = "";
                }
            }
        }
        document.body.addEventListener("click", function (e) {
            if (e.target.closest(".opt") || e.target.classList.contains("opt")) {
                setTimeout(updateImageSourceVisibility, 100);
            }
        });
        setTimeout(updateImageSourceVisibility, 500);
    }
    setupImageSourceVisibility();
    document.addEventListener("input", function (e) {
        if (!HN_WIZARD || !HN_WIZARD.textMaxLength) {
            return;
        }
        const num = parseInt(HN_WIZARD.textMaxLength, 10);
        if (isNaN(num) || num <= 0) {
            return;
        }
        if (e.target && (e.target.id === "txt-input" || e.target.classList.contains("panel-txt-input"))) {
            if (e.target.value.length > num) {
                e.target.value = e.target.value.substring(0, num);
            }
            let nextElementSibling = e.target.nextElementSibling;
            if (!nextElementSibling || !nextElementSibling.classList.contains("hn-char-counter")) {
                nextElementSibling = document.createElement("div");
                nextElementSibling.className = "hn-char-counter";
                nextElementSibling.style.fontSize = "12px";
                nextElementSibling.style.color = "#666";
                nextElementSibling.style.marginTop = "4px";
                nextElementSibling.style.textAlign = "right";
                e.target.parentNode.insertBefore(nextElementSibling, e.target.nextSibling);
            }
            let length2 = e.target.value.length;
            nextElementSibling.textContent = length2 + " / " + num + " ký tự";
            if (length2 >= num) {
                nextElementSibling.style.color = "#e74c3c";
            } else {
                nextElementSibling.style.color = "#666";
            }
        }
    });
})();