<?php
const ADDRESS_FIELDS = ['street', 'unit', 'city', 'state', 'zip'];
const STATES = [
    'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas', 'CA' => 'California',
    'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware', 'DC' => 'District of Columbia', 'FL' => 'Florida',
    'GA' => 'Georgia', 'HI' => 'Hawaii', 'ID' => 'Idaho', 'IL' => 'Illinois', 'IN' => 'Indiana',
    'IA' => 'Iowa', 'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana', 'ME' => 'Maine',
    'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota', 'MS' => 'Mississippi',
    'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska', 'NV' => 'Nevada', 'NH' => 'New Hampshire',
    'NJ' => 'New Jersey', 'NM' => 'New Mexico', 'NY' => 'New York', 'NC' => 'North Carolina', 'ND' => 'North Dakota',
    'OH' => 'Ohio', 'OK' => 'Oklahoma', 'OR' => 'Oregon', 'PA' => 'Pennsylvania', 'RI' => 'Rhode Island',
    'SC' => 'South Carolina', 'SD' => 'South Dakota', 'TN' => 'Tennessee', 'TX' => 'Texas', 'UT' => 'Utah',
    'VT' => 'Vermont', 'VA' => 'Virginia', 'WA' => 'Washington', 'WV' => 'West Virginia', 'WI' => 'Wisconsin',
    'WY' => 'Wyoming',
];

function posted_address(): array
{
    return array_combine(ADDRESS_FIELDS, array_map('field', ADDRESS_FIELDS));
}

/** Returns '' when the address is a complete US address. */
function address_error(array $a): string
{
    if ($a['street'] === '' || mb_strlen($a['street']) > 150) {
        return 'Enter a street address (up to 150 characters).';
    }
    if (mb_strlen($a['unit']) > 50) {
        return 'Use up to 50 characters for the apartment or unit.';
    }
    if ($a['city'] === '' || mb_strlen($a['city']) > 100) {
        return 'Enter a city (up to 100 characters).';
    }
    if (!isset(STATES[$a['state']])) {
        return 'Choose a state.';
    }
    if (!preg_match('/^\d{5}(-\d{4})?$/D', $a['zip'])) {
        return 'Enter a ZIP code like 10031 or 10031-1234.';
    }
    return '';
}

/** "1 Main St, Apt 2" on one line, "New York, NY 10031" on the next. */
function format_address(array $a): string
{
    return $a['street'] . ($a['unit'] === '' ? '' : ', ' . $a['unit']) . "\n{$a['city']}, {$a['state']} {$a['zip']}";
}

function state_options(string $selected): string
{
    $html = '<option value="">State</option>';
    foreach (STATES as $code => $name) {
        $html .= "<option value=\"$code\"" . ($code === $selected ? ' selected' : '') . ">$name</option>";
    }
    return $html;
}

/** The address part of the checkout and My Account forms. */
function address_inputs(array $a): void
{ ?>
                <label for="street">Street address</label>
                <input id="street" type="text" name="street" value="<?= e($a['street']) ?>" required maxlength="150" autocomplete="address-line1">
                <label for="unit">Apt, suite or unit (optional)</label>
                <input id="unit" type="text" name="unit" value="<?= e($a['unit']) ?>" maxlength="50" autocomplete="address-line2">
                <div class="address-row">
                    <div>
                        <label for="city">City</label>
                        <input id="city" type="text" name="city" value="<?= e($a['city']) ?>" required maxlength="100" autocomplete="address-level2">
                    </div>
                    <div>
                        <label for="state">State</label>
                        <select id="state" name="state" required autocomplete="address-level1"><?= state_options($a['state']) ?></select>
                    </div>
                    <div>
                        <label for="zip">ZIP code</label>
                        <input id="zip" type="text" name="zip" value="<?= e($a['zip']) ?>" required pattern="\d{5}(-\d{4})?" title="A ZIP code like 10031" inputmode="numeric" autocomplete="postal-code">
                    </div>
                </div>
<?php }
