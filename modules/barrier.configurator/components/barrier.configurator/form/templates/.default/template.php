<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Page\Asset;

/** @var string $templateFolder */
Asset::getInstance()->addCss($templateFolder . '/fonts.css');
Asset::getInstance()->addCss($templateFolder . '/style.css');
Asset::getInstance()->addJs($templateFolder . '/script.js');
?>
<div class="bc-container">
    <div
        class="barrier-configurator bc mb-5"
        id="barrier-configurator"
        data-component="<?= htmlspecialcharsbx($arResult['COMPONENT_NAME'] ?? '') ?>"
        data-signed="<?= htmlspecialcharsbx($arResult['SIGNED_PARAMETERS'] ?? '') ?>"
    >
        <h1 class="h1"> Подберите шлагбаум под свои задачи</h1>
        <form class="barrier-configurator__form" id="barrier-form">
            <!-- 1. Выбор дизайна -->
            <section class="bc__section">
                <h3 class="bc__section-title"> 
                    1.<span>Выберите дизайн</span>
                </h3>
                <div class="bc__options">
                    <div class="bc__option">
                        <label class="bc__option-label">
                            <div class="bc__option-content">
                            <div class="bc__option-image">
                                <img src="<?= $templateFolder ?>/images/standart.svg" alt="Стандарт">
                            </div>
                            <div class="bc__option-wrapper">
                                <div class="bc__option-title">
                                    <input class="bc__radio-input" name="design" type="radio" value="standard" checked />
                                    <label class="bc__radio-label" for="check-standard"></label>
                                <h2>Стандарт</h2>
                                </div>
                                <ul class="bc__option-list">
                                <li>Место для установки фотоэлемента</li>
                                </ul>
                            </div>
                            </div>
                        </label>
                    </div>
                    <div class="bc__option">
                        <label class="bc__option-label">
                        <div class="bc__option-content">
                            <div class="bc__option-image">
                                <img src="<?= $templateFolder ?>/images/premium.svg" alt="Премиум">
                            </div>
                            <div class="bc__option-wrapper">
                                <div class="bc__option-title">
                                    <input class="bc__radio-input" id="check-premium" type="radio" name="design" value="premium" />
                                    <label class="bc__radio-label" for="check-premium"></label>
                                    <h2>Премиум</h2>
                                </div>
                                <ul class="bc__option-list">
                                    <li>Сигнальная индикация</li>
                                    <li>Встроеннный фотоэлемент</li>
                                    <li>Датчик вскрытия корпуса</li>
                                    <li>Удобный доступ к плате управления</li>
                                </ul>
                            </div>
                        </div>
                        </label>
                    </div>
                </div>
            </section>

            <!-- 2. Ширина проезда -->
            <section class="bc__section">
                <h3 class="bc__section-title"> 2.<span>Укажите ширину проезда в метрах</span></h3>
                <div class="bc__section-wrapper">
                <h4 class="bc__section-title-small">Длина шлагбаума </h4>
                <div class="bc__height-control">
                    <div class="bc__height-control-inner"><input class="bc__height-radio" id="height-2.3" type="radio" name="height" value="2.3" /><label class="bc__height-segment bc__height-segment--first" for="height-2.3">2.3</label></div>
                    <div class="bc__height-control-inner"><input class="bc__height-radio" id="height-3" type="radio" name="height" value="3" checked="" /><label class="bc__height-segment" for="height-3">3</label></div>
                    <div class="bc__height-control-inner"><input class="bc__height-radio" id="height-4.3" type="radio" name="height" value="4.3" /><label class="bc__height-segment" for="height-4.3">4.3</label></div>
                    <div class="bc__height-control-inner"><input class="bc__height-radio" id="height-6" type="radio" name="height" value="6" /><label class="bc__height-segment" for="height-6">6</label></div>
                </div>
                <h5 class="bc__section-title-xs-small">Укажите ширину проезда</h5>
                <div class="bc__width-slider">
                    <div class="bc__width-slider-track">
                        <input id="width-slider" class="bc__width-slider-input" type="range" name="width" min="2" max="6" step="0.1" value="2.7" />
                    </div>
                    <div class="bc__width-slider-labels">
                        <span class="bc__width-slider-label-min">2 м</span>
                        <span id="width-value" class="bc__width-slider-value">2.7</span>
                        <span class="bc__width-slider-label-max">6 м</span>
                    </div>
                </div>
                </div>
            </section>


            <!-- 3. Особые условия -->
            <section class="bc__section">
                <h3 class="bc__section-title"> 3. <span>Есть особые условия эксплуатации?</span></h3>
                <div class="bc__section-wrapper">
                    <div class="bc__conditions">
                        <div class="bc__radio">
                        <input class="bc__radio-input" id="condition-temp" type="radio" name="conditions[]" value="Температура до -60 °С" />
                        <label class="bc__radio-label" for="condition-temp">Температура до -60 °С</label>
                        </div>
                        <div class="bc__radio">
                        <input class="bc__radio-input" id="condition-speed" type="radio" name="conditions[]" value="Скорость открытия меньше 1,5 секунд" />
                        <label class="bc__radio-label" for="condition-speed">Скорость открытия меньше 1,5 секунд</label>
                        </div>
                        <div class="bc__radio">
                        <input class="bc__radio-input" id="condition-ceiling" type="radio" name="conditions[]" value="Потолок ниже 3 метров" />
                        <label class="bc__radio-label" for="condition-ceiling">Потолок ниже 3 метров</label>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4. Тип стрелы -->
            <section class="bc__section">
                <h3 class="bc__section-title"> 4. <span>Выберите тип стрелы</span></h3>
                <div class="bc__section-content">
                    <div class="bc__options">
                    <div class="bc__option bc__option-image--small">
                        <label class="bc__option-label">
                            <div class="bc__option-content">
                                <div class="bc__option-image">
                                    <img src="<?= $templateFolder ?>/images/signal.svg" alt="Тип 1">
                                </div>
                                <div class="bc__option-wrapper">
                                    <div class="bc__option-title">
                                        <input class="bc__radio-input" id="check-signal" type="radio" name="boom_type" value="signal" checked />
                                        <label class="bc__radio-label" for="check-signal"></label>
                                        <h3>С сигнальной индикацией и буферной накладкой</h3>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>
                        <div class="bc__option bc__option-image--small">
                            <label class="bc__option-label">
                                <div class="bc__option-content">
                                    <div class="bc__option-image">
                                        <img src="<?= $templateFolder ?>/images/windproof.svg" alt="Тип 2">
                                    </div>
                                    <div class="bc__option-wrapper">
                                        <div class="bc__option-title">
                                            <input class="bc__radio-input" id="check-width" type="radio" name="boom_type" value="signal" />
                                            <label class="bc__radio-label" for="check-width"></label>
                                            <h3>Ветроустойчивая без индикации</h3>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="bc__section-content">
                    <div class="bc__button--wrapper">
                        <button id="consultation-btn" type="button" class="bc__button bc__button--fixed">Получить консультацию</button>
                    </div>
                </div>
            </section>
        </form>
    </div>
</div>
<!-- Попап с формой -->
<div class="barrier-configurator">
<div class="barrier-configurator barrier-popup" id="consultation-popup">
    <div class="barrier-popup__overlay"></div>
    <div class="barrier-popup__content">
        <button class="barrier-popup__close" id="popup-close">
        </button>
        <div class="barrier-popup__illustration">
            <!-- Иконка консультанта -->
            <img src="<?= $templateFolder ?>/images/consultant.svg" alt="Консультант">
        </div>
        <h2 class="barrier-popup__title">Получить консультацию</h2>
        <p class="barrier-popup__description">Наш сотрудник свяжется с вами в удобное время</p>
        
        <form class="barrier-popup__form" id="consultation-form">
            <div class="barrier-popup__field">
                <label class="barrier-popup__label">Имя</label>
                <input type="text" 
                       name="name" 
                       class="barrier-popup__input" 
                       placeholder="Имя"
                 >
            </div>
            
            <div class="barrier-popup__field">
                <label class="barrier-popup__label">Email<span class="barrier-popup__required">*</span></label>
                <input type="email" 
                       name="email" 
                       class="barrier-popup__input" 
                       placeholder="Email"
                       required>
            </div>
            
            <div class="barrier-popup__field">
                <label class="barrier-popup__label">Сообщение<span class="barrier-popup__required">*</span></label>
                <textarea name="message" 
                          class="barrier-popup__textarea" 
                          placeholder="Сообщение"
                          rows="4"
                          required></textarea>
            </div>
            
            <button type="submit" 
                    class="barrier-popup__submit bc__button bc__button--full" 
                    id="popup-submit-btn"
                    disabled>
                Отправить
            </button>
        </form>
    </div>
</div>

<!-- Модальное окно статуса -->
<div class="barrier-status" id="consultation-status" aria-hidden="true">
    <div class="barrier-status__overlay"></div>
    <div class="barrier-popup__content">
        <button class="barrier-popup__close" id="status-close-btn" type="button"
          aria-label="Закрыть окно">
        </button>
        <div class="barrier-popup__illustration"><!-- Иконка консультанта -->
            <img class="d-sm-inline-block d-none" src="<?= $templateFolder ?>/images/consultant.svg" alt="Консультант">
        </div>
        <h3 class="barrier-popup__title" id="status-title">Статус</h3>
        <p class="barrier-popup__description" id="status-message"></p>
    </div>
</div>
</div>

