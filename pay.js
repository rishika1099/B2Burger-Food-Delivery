// Card details stay in this page. They are checked here and never sent or saved.
const BRANDS = [
    { id: 'visa', label: 'Visa', starts: /^4/, lengths: [13, 16, 19], cvc: 3 },
    { id: 'mastercard', label: 'Mastercard', starts: /^(5[1-5]|222[1-9]|22[3-9]|2[3-6]|27[01]|2720)/, lengths: [16], cvc: 3 },
    { id: 'amex', label: 'American Express', starts: /^3[47]/, lengths: [15], cvc: 4 },
    { id: 'discover', label: 'Discover', starts: /^(6011|64[4-9]|65)/, lengths: [16, 19], cvc: 3 },
    { id: 'diners-club', label: 'Diners Club', starts: /^3(0[0-5]|[689])/, lengths: [14, 16, 19], cvc: 3 },
    { id: 'jcb', label: 'JCB', starts: /^35(2[89]|[3-8])/, lengths: [16, 19], cvc: 3 },
];

// The card networks' published test numbers. Any other card is refused, so nobody pays with a real one by mistake.
const TEST_CARDS = [
    '4242424242424242', '4111111111111111', '5555555555554444', '2223003122003222', '5105105105105100',
    '378282246310005', '371449635398431', '6011111111111117', '6011000990139424',
    '3056930009020004', '36227206271667', '3566002020360505',
];
const DECLINED_CARD = '4000000000000002';

function findBrand(number) {
    return BRANDS.find(brand => brand.starts.test(number)) || null;
}

function formatNumber(number, brand) {
    const groups = brand && (brand.id === 'amex' || (brand.id === 'diners-club' && number.length <= 14))
        ? /^(\d{1,4})(\d{1,6})?(\d{1,5})?/
        : /^(\d{1,4})(\d{1,4})?(\d{1,4})?(\d{1,4})?(\d{1,3})?/;
    return (number.match(groups) || []).slice(1).filter(Boolean).join(' ');
}

// The Luhn check catches mistyped card numbers.
function passesLuhn(number) {
    let sum = 0;
    [...number].reverse().forEach((digit, i) => {
        const value = i % 2 ? digit * 2 : Number(digit);
        sum += value > 9 ? value - 9 : value;
    });
    return sum % 10 === 0;
}

function cardProblem({ number, expiry, cvc, name }, today = new Date()) {
    const brand = findBrand(number);
    if (!number) return ['number', 'Enter your card number.'];
    if (!brand) return ['number', 'This card type is not accepted.'];
    if (!brand.lengths.includes(number.length) || !passesLuhn(number)) return ['number', 'Check your card number.'];
    const month = Number(expiry.slice(0, 2));
    if (expiry.length !== 4 || month < 1 || month > 12) return ['expiry', 'Enter the expiry date as MM / YY.'];
    if (new Date(2000 + Number(expiry.slice(2)), month, 1) <= today) return ['expiry', 'This card has expired.'];
    if (cvc.length !== brand.cvc) return ['cvc', `Enter the ${brand.cvc}-digit security code.`];
    if (!name) return ['name', 'Enter the name on the card.'];
    if (number === DECLINED_CARD) return ['number', 'Your card was declined. Try another card.'];
    if (!TEST_CARDS.includes(number)) return ['number', 'Real cards are not accepted. Use a test card, such as 4242 4242 4242 4242.'];
    return null;
}

function startPage() {
    const input = id => document.getElementById('card-' + id);
    const digits = id => input(id).value.replace(/\D/g, '');
    const error = input('error');
    const button = document.getElementById('pay-button');

    // Reformats while keeping the cursor after the same digit.
    function rewrite(field, text) {
        const before = field.value.slice(0, field.selectionStart).replace(/\D/g, '').length;
        field.value = text;
        let at = 0;
        for (let seen = 0; at < text.length && seen < before; at++) {
            if (/\d/.test(text[at])) seen++;
        }
        field.setSelectionRange(at, at);
    }

    function showBrand() {
        let number = digits('number');
        const brand = findBrand(number);
        number = number.slice(0, brand ? Math.max(...brand.lengths) : 19);
        rewrite(input('number'), formatNumber(number, brand));
        document.querySelectorAll('[data-brand]').forEach(logo => {
            logo.classList.toggle('found', brand !== null && logo.dataset.brand === brand.id);
            logo.classList.toggle('faded', brand !== null && logo.dataset.brand !== brand.id);
        });
        input('brand').textContent = brand ? brand.label : '';
        input('cvc').maxLength = brand ? brand.cvc : 4;
        input('cvc').placeholder = brand && brand.cvc === 4 ? '4 digits' : 'CVC';
    }

    input('number').addEventListener('input', showBrand);
    input('cvc').addEventListener('input', () => rewrite(input('cvc'), digits('cvc')));
    input('expiry').addEventListener('input', () => {
        let value = digits('expiry').slice(0, 4);
        if (/^[2-9]/.test(value)) value = ('0' + value).slice(0, 4);
        rewrite(input('expiry'), value.length > 2 ? value.slice(0, 2) + ' / ' + value.slice(2) : value);
        if (value.length === 2 && input('expiry').value === value) input('expiry').setSelectionRange(2, 2);
    });
    document.getElementById('pay-form').addEventListener('submit', event => {
        const problem = cardProblem({
            number: digits('number'), expiry: digits('expiry'), cvc: digits('cvc'), name: input('name').value.trim(),
        });
        document.querySelectorAll('.checkout-form [aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
        error.hidden = !problem;
        if (problem) {
            event.preventDefault();
            error.textContent = problem[1];
            input(problem[0]).setAttribute('aria-invalid', 'true');
            input(problem[0]).focus();
            return;
        }
        button.disabled = true;
        button.textContent = 'PAYING...';
    });
    // The browser may restore this page after "back", so put the button and logos right again.
    const label = button.textContent;
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        button.textContent = label;
        showBrand();
    });
}

if (typeof document !== 'undefined') {
    startPage();
}
