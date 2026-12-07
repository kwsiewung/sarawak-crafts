<div class="mb-3">
    <label class="form-label" for="full_name">Full name</label>
    <input class="form-control" id="full_name" name="full_name" autocomplete="name"
           value="<?= auth_escape($values['full_name'] ?? '') ?>" minlength="3" maxlength="100"
           pattern="(?=.*\p{L})[\p{L} '.@\/]{3,100}" aria-describedby="full-name-help" required>
    <div class="form-text" id="full-name-help">Use letters, spaces, or any of these characters: ' . @ /</div>
</div>
<div class="mb-3">
    <label class="form-label" for="email">Email address</label>
    <input class="form-control" type="email" id="email" name="email" autocomplete="email"
           value="<?= auth_escape($values['email'] ?? '') ?>" maxlength="100" required>
</div>
<div class="mb-3">
    <label class="form-label" for="contact_number">Malaysian mobile number</label>
    <input class="form-control" type="tel" id="contact_number" name="contact_number" autocomplete="tel"
           value="<?= auth_escape($values['contact_number'] ?? '') ?>" maxlength="15"
           pattern="(?:0|\+?60)1[0-9]{8,9}" placeholder="0123456789" required>
</div>
<div class="mb-3">
    <label class="form-label" for="address_line">Delivery address</label>
    <input class="form-control" id="address_line" name="address_line" autocomplete="street-address"
           value="<?= auth_escape($values['address_line'] ?? '') ?>" minlength="10" maxlength="200" required>
</div>
<div class="row">
    <div class="col-sm-4 mb-3">
        <label class="form-label" for="postcode">Postcode</label>
        <input class="form-control" id="postcode" name="postcode" autocomplete="postal-code" inputmode="numeric"
               value="<?= auth_escape($values['postcode'] ?? '') ?>" maxlength="5" pattern="[0-9]{5}" required>
    </div>
    <div class="col-sm-8 mb-3">
        <label class="form-label" for="city">City</label>
        <input class="form-control" id="city" name="city" autocomplete="address-level2"
               value="<?= auth_escape($values['city'] ?? '') ?>" maxlength="50" required>
    </div>
</div>
<div class="mb-3">
    <label class="form-label" for="state">State or federal territory</label>
    <select class="form-select" id="state" name="state" autocomplete="address-level1" required>
        <option value="">Select a state or federal territory</option>
        <?php foreach (AUTH_STATES as $state): ?>
            <option value="<?= auth_escape($state) ?>" <?= ($values['state'] ?? '') === $state ? 'selected' : '' ?>>
                <?= auth_escape($state) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
