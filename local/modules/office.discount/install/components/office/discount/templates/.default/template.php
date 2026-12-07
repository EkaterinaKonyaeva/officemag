<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}
?>

<div class="office-discount" data-discount>
    <div class="office-discount__grid">
        <section class="office-discount__card office-discount__card--offer" aria-labelledby="office-discount-offer">
            <h2 id="office-discount-offer">Персональная скидка</h2>
            <p>Получите случайную скидку от 1 до 50%. Код действует 3 часа.</p>
            <form method="post" action="/discount/">
                <input type="hidden" name="sessid" value="<?= htmlspecialcharsbx(bitrix_sessid()) ?>">
                <button class="office-discount__button office-discount__button--primary" type="submit"
                        name="discount_action" value="issue">Получить скидку</button>
            </form>
        </section>

        <section class="office-discount__card" aria-labelledby="office-discount-check">
            <h2 id="office-discount-check">Уже есть код?</h2>
            <p>Узнайте, действует ли ваш код и какой у него процент скидки.</p>
            <form method="post" action="/discount/">
                <input type="hidden" name="sessid" value="<?= htmlspecialcharsbx(bitrix_sessid()) ?>">
                <label for="discount-code">Код скидки</label>
                <input class="office-discount__input" id="discount-code" name="discount_code" type="text"
                       maxlength="32" value="<?= htmlspecialcharsbx($arResult['INPUT_CODE']) ?>"
                       placeholder="Вставьте код" autocomplete="off" autocapitalize="off" spellcheck="false" required>
                <button class="office-discount__button" type="submit"
                        name="discount_action" value="check">Проверить скидку</button>
            </form>
        </section>
    </div>

    <div class="office-discount__result" data-discount-result<?= $arResult['MESSAGE'] === null ? ' hidden' : '' ?>>
        <p class="office-discount__message" data-discount-message role="status"><?= htmlspecialcharsbx($arResult['MESSAGE'] ?? '') ?></p>
        <div data-discount-code<?= $arResult['ISSUED_CODE'] === null ? ' hidden' : '' ?>>
            <p class="office-discount__hint">Код скидки</p>
            <div class="office-discount__code-row">
                <code><?= htmlspecialcharsbx($arResult['ISSUED_CODE'] ?? '') ?></code>
                <button class="office-discount__button" type="button" data-discount-copy hidden>Скопировать код</button>
            </div>
            <p class="office-discount__hint" data-discount-copy-status role="status"></p>
        </div>
    </div>
</div>
