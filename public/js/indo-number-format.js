(function () {
    if (window.__indoNumberFormatLoaded) return;
    window.__indoNumberFormatLoaded = true;

    var INDO_SELECTOR = 'input[type="number"], input[data-indo-force="1"], input[data-fixed-decimals], input.rupiah-input, input.nominal-input, input.indo-number-input';

    // Parser angka universal (Excel Accounting, Comma Style, Rp, IDR, format Indonesia, spasi, NBSP)
    window.smartCleanNumberString = function (val, preferIndoDots) {
        if (val === null || val === undefined) return '';
        var str = String(val).replace(/rp|idr|\$|[\s\u00A0]/gi, '').trim();
        if (str === '' || str === '-') return str === '-' ? '0' : '';
        if (/^\((.+)\)$/.test(str)) {
            str = '-' + str.slice(1, -1);
        }
        var lastComma = str.lastIndexOf(',');
        var lastDot = str.lastIndexOf('.');
        if (lastComma !== -1 && lastDot !== -1) {
            if (lastDot > lastComma) {
                str = str.replace(/,/g, '');
            } else {
                str = str.replace(/\./g, '').replace(',', '.');
            }
        } else if (lastComma !== -1) {
            if (preferIndoDots || /,\d{1,3}$/.test(str)) {
                str = str.replace(/,/g, '.');
            } else {
                str = str.replace(/,/g, '');
            }
        } else if (lastDot !== -1) {
            if ((str.match(/\./g) || []).length > 1 || (preferIndoDots && /^\-?\d{1,3}(\.\d{3})+$/.test(str))) {
                str = str.replace(/\./g, '');
            }
        }
        return str;
    };

    window.formatIndoDisplay = function (machineVal, allowDecimal, fixedDecimals) {
        if (machineVal === null || machineVal === undefined || machineVal === '') return '';
        var num = Number(machineVal);
        if (isNaN(num)) return '';
        var fixedDec = fixedDecimals ? parseInt(fixedDecimals, 10) : 0;
        if (fixedDec > 0) {
            var fFactor = Math.pow(10, fixedDec);
            var fRounded = Math.round(num * fFactor) / fFactor;
            return fRounded.toLocaleString('id-ID', {
                minimumFractionDigits: fixedDec,
                maximumFractionDigits: fixedDec
            });
        }
        if (!allowDecimal) {
            return Math.round(num).toLocaleString('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }
        var rounded = Math.round(num * 1000) / 1000;
        return rounded.toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 3
        });
    };

    window.toMachineNumberString = function (rawVal, allowDecimal, isInitialDbValue, fixedDecimals) {
        if (rawVal === null || rawVal === undefined) return '';
        var str = String(rawVal).trim();
        if (str === '') return '';
        var cleaned = isInitialDbValue
            ? str
            : window.smartCleanNumberString(str, true);
        var num = Number(cleaned);
        if (isNaN(num)) return '';
        var fixedDec = fixedDecimals ? parseInt(fixedDecimals, 10) : 0;
        if (fixedDec > 0) {
            var fFactor = Math.pow(10, fixedDec);
            return (Math.round(num * fFactor) / fFactor).toFixed(fixedDec);
        }
        if (!allowDecimal) {
            return String(Math.round(num));
        }
        var rounded = Math.round(num * 1000) / 1000;
        return String(rounded);
    };

    window.initIndoNumberInput = function (el) {
        if (!el || el.tagName !== 'INPUT' || el.dataset.indoNum === '1' || el.dataset.noIndoFormat === '1') {
            return;
        }
        var fixedDec = el.dataset.fixedDecimals ? parseInt(el.dataset.fixedDecimals, 10) : 0;
        var isForced = el.dataset.indoForce === '1' ||
            fixedDec > 0 ||
            el.classList.contains('rupiah-input') ||
            el.classList.contains('nominal-input') ||
            el.classList.contains('indo-number-input');

        if (el.type !== 'number' && !isForced) {
            return;
        }
        if (el.closest('.dataTables_length') || el.closest('#bdg-grid-table') || el.closest('.bdg-wrap')) {
            return;
        }

        var step = (el.getAttribute('step') || '').trim();
        var allowDecimal = fixedDec > 0 || el.dataset.allowDecimal === '1' || step === 'any' || step.indexOf('.') !== -1;
        el.dataset.indoNum = '1';
        el.dataset.allowDecimal = allowDecimal ? '1' : '0';
        el.type = 'text';
        el.inputMode = allowDecimal ? 'decimal' : 'numeric';

        if (el.value !== '') {
            var initMachine = window.toMachineNumberString(el.value, allowDecimal, true, fixedDec);
            if (initMachine !== '') {
                el.value = window.formatIndoDisplay(initMachine, allowDecimal, fixedDec);
            }
        }

        el.addEventListener('focus', function () {
            if (el.readOnly || el.disabled) return;
            var m = window.toMachineNumberString(el.value, allowDecimal, false, fixedDec);
            if (m !== '') {
                el.value = allowDecimal ? m.replace('.', ',') : m;
            }
        });

        el.addEventListener('blur', function () {
            if (el.value.trim() === '') return;
            var m = window.toMachineNumberString(el.value, allowDecimal, false, fixedDec);
            if (m !== '') {
                el.value = window.formatIndoDisplay(m, allowDecimal, fixedDec);
            }
        });
    };

    function patchJQueryVal() {
        if (window.jQuery && !window.jQuery.fn._indoValPatched) {
            var origVal = window.jQuery.fn.val;
            window.jQuery.fn.val = function (value) {
                if (arguments.length === 0) {
                    var el = this[0];
                    if (el && el.dataset && el.dataset.indoNum === '1') {
                        return window.toMachineNumberString(el.value, el.dataset.allowDecimal === '1', false, el.dataset.fixedDecimals);
                    }
                    return origVal.apply(this, arguments);
                }
                return this.each(function () {
                    if (this.dataset && this.dataset.indoNum === '1') {
                        var allowDec = this.dataset.allowDecimal === '1';
                        var fDec = this.dataset.fixedDecimals;
                        var machine = window.toMachineNumberString(value, allowDec, typeof value === 'number' || /^\-?\d+(\.\d+)?$/.test(String(value).trim()), fDec);
                        this.value = (document.activeElement === this)
                            ? (allowDec ? machine.replace('.', ',') : machine)
                            : window.formatIndoDisplay(machine, allowDec, fDec);
                    } else {
                        origVal.call(window.jQuery(this), value);
                    }
                });
            };
            window.jQuery.fn._indoValPatched = true;
        }
    }

    patchJQueryVal();

    document.addEventListener('DOMContentLoaded', function () {
        patchJQueryVal();
        document.querySelectorAll(INDO_SELECTOR).forEach(window.initIndoNumberInput);

        if (window.MutationObserver && document.body) {
            var obs = new MutationObserver(function (mutations) {
                mutations.forEach(function (m) {
                    m.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) {
                            if (node.matches && node.matches(INDO_SELECTOR)) {
                                window.initIndoNumberInput(node);
                            }
                            if (node.querySelectorAll) {
                                node.querySelectorAll(INDO_SELECTOR).forEach(window.initIndoNumberInput);
                            }
                        }
                    });
                });
            });
            obs.observe(document.body, { childList: true, subtree: true });
        }
    });

    // Sebelum form dikirim (submit biasa atau FormData), konversi semua [data-indo-num] ke angka mesin murni
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.querySelectorAll) return;
        form.querySelectorAll('input[data-indo-num="1"]').forEach(function (el) {
            var m = window.toMachineNumberString(el.value, el.dataset.allowDecimal === '1', false);
            if (m !== '') {
                el.value = m;
            }
        });
    }, true);

    // Global paste sanitizer untuk semua input angka (baik type="number" maupun [data-indo-num])
    document.addEventListener('paste', function (e) {
        var el = e.target;
        if (!el || el.tagName !== 'INPUT' || el.readOnly || el.disabled) {
            return;
        }
        var isIndo = el.dataset && el.dataset.indoNum === '1';
        if (el.type !== 'number' && !isIndo) {
            return;
        }
        var pasted = (e.clipboardData || window.clipboardData) && (e.clipboardData || window.clipboardData).getData('text');
        if (!pasted) return;
        var allowDecimal = isIndo
            ? (el.dataset.allowDecimal === '1')
            : ((el.getAttribute('step') || '').trim() === 'any' || (el.getAttribute('step') || '').indexOf('.') !== -1);
        var cleaned = window.smartCleanNumberString(pasted, true);
        if (cleaned !== '' && !isNaN(Number(cleaned))) {
            e.preventDefault();
            var machine = window.toMachineNumberString(cleaned, allowDecimal, true);
            el.value = isIndo ? (allowDecimal ? machine.replace('.', ',') : machine) : machine;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }, true);
})();
