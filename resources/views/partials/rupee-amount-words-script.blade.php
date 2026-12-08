<script>
(function () {
    if (window.muyAmountInWords) return;

    window.muyAmountInWords = function (raw) {
        const n = Math.floor(Math.abs(parseFloat(String(raw).replace(/,/g, '')) || 0));
        if (!raw && raw !== 0) return '';
        if (!Number.isFinite(n) || n <= 0) return '';
        const a = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine',
            'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        const b = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
        function numToWords(x) {
            if (x < 20) return a[x];
            if (x < 100) return b[Math.floor(x / 10)] + (x % 10 ? '-' + a[x % 10] : '');
            if (x < 1000) return a[Math.floor(x / 100)] + ' hundred' + (x % 100 ? ' and ' + numToWords(x % 100) : '');
            if (x < 100000) return numToWords(Math.floor(x / 1000)) + ' thousand ' + numToWords(x % 1000);
            if (x < 10000000) return numToWords(Math.floor(x / 100000)) + ' lakh ' + numToWords(x % 100000);
            return numToWords(Math.floor(x / 10000000)) + ' crore ' + numToWords(x % 10000000);
        }
        const words = numToWords(n).replace(/\s+/g, ' ').trim();
        return words ? ('₹ ' + words.charAt(0).toUpperCase() + words.slice(1) + ' only') : '';
    };

    window.muyBindAmountWords = function (root) {
        (root || document).querySelectorAll('[data-amount-words-for]').forEach(function (input) {
            if (input.dataset.amountWordsBound === '1') return;
            input.dataset.amountWordsBound = '1';
            function sync() {
                const out = document.getElementById(input.getAttribute('data-amount-words-for'));
                if (!out) return;
                const text = window.muyAmountInWords(input.value);
                out.textContent = text;
                out.hidden = !text;
            }
            input.addEventListener('input', sync);
            input.addEventListener('change', sync);
            sync();
        });
    };
})();
</script>
