(function() {
    'use strict';

    function initBarrierConfigurator() {
        const container = document.getElementById('barrier-configurator');
        const componentName = container?.dataset?.component;
        const signedParameters = container?.dataset?.signed;

        if (!container || !componentName || !signedParameters) {
            console.warn('Barrier configurator: нет данных для AJAX-взаимодействия');
            return;
        }

        const form = document.getElementById('barrier-form');
        const consultationBtn = document.getElementById('consultation-btn');
        const popup = document.getElementById('consultation-popup');
        const popupClose = document.getElementById('popup-close');
        const consultationForm = document.getElementById('consultation-form');
        const submitBtn = document.getElementById('popup-submit-btn');
        const widthSlider = document.getElementById('width-slider');
        const widthValue = document.getElementById('width-value');
        const latinEmailRegex = /^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/;
        const latinEmailMessage = 'Email не валидный';
        const requiredFieldMessage = 'Поле обязательно для заполнения';

        const statusModal = document.getElementById('consultation-status');
        const statusMessage = document.getElementById('status-message');
        const statusTitle = document.getElementById('status-title');
        const statusCloseBtn = document.getElementById('status-close-btn');
        const statusOverlay = statusModal?.querySelector('.barrier-status__overlay');

        // Проверяем наличие основных элементов
        if (!form || !consultationBtn || !popup || !consultationForm || !submitBtn) {
            console.warn('Barrier configurator: некоторые элементы не найдены в DOM');
            return;
        }

        let barrierParams = {};

        // Обновление значения слайдера
        if (widthSlider && widthValue) {
            widthSlider.addEventListener('input', function() {
                widthValue.textContent = this.value + ' м';
            });
        }

        // Сбор параметров шлагбаума
        function collectBarrierParams() {
            if (!form) return;
            
            const formData = new FormData(form);
            
            barrierParams = {
                design: formData.get('design') || '',
                length: formData.get('length') || '',
                width: formData.get('width') || '',
                conditions: formData.getAll('conditions[]') || [],
                boom_type: formData.get('boom_type') || ''
            };
        }

        // Открытие попапа
        consultationBtn.addEventListener('click', function() {
            collectBarrierParams();
            popup.classList.add('barrier-popup--active');
            document.body.style.overflow = 'hidden';
        });

        // Закрытие попапа
        function closePopup() {
            popup.classList.remove('barrier-popup--active');
            document.body.style.overflow = '';
            if (consultationForm) {
                consultationForm.reset();
                clearAllFieldErrors();
            }
            updateSubmitButton();
        }

        if (popupClose) {
            popupClose.addEventListener('click', closePopup);
        }
        
        popup.addEventListener('click', function(e) {
            if (e.target.classList.contains('barrier-popup__overlay')) {
                closePopup();
            }
        });

        if (statusCloseBtn) {
            statusCloseBtn.addEventListener('click', hideStatusModal);
        }

        if (statusOverlay) {
            statusOverlay.addEventListener('click', hideStatusModal);
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && statusModal?.classList.contains('barrier-status--active')) {
                hideStatusModal();
            }
        });

        // Валидация формы
        const formInputs = consultationForm.querySelectorAll('input[required], textarea[required]');
        
        function validateForm(showMessages) {
            if (!formInputs || formInputs.length === 0) {
                return false;
            }
            
            let isValid = true;
            let firstInvalid = null;
            
            formInputs.forEach(function(input) {
                const fieldIsValid = validateField(input, showMessages);
                if (!fieldIsValid) {
                        isValid = false;
                    if (!firstInvalid) {
                        firstInvalid = input;
                    }
                }
            });

            if (!isValid && showMessages && firstInvalid) {
                firstInvalid.focus();
            }
            
            return isValid;
        }

        function validateField(input, showMessages = true) {
            const value = input.value.trim();

            if (showMessages) {
                clearFieldError(input);
            }

            if (!value) {
                if (showMessages) {
                    setFieldError(input, requiredFieldMessage);
                }
                return false;
            }

            if (input.type === 'email' && !latinEmailRegex.test(value)) {
                if (showMessages) {
                    setFieldError(input, latinEmailMessage);
                }
                return false;
            }

            return true;
        }

        function updateSubmitButton() {
            if (submitBtn) {
                submitBtn.disabled = !validateForm(false);
                submitBtn.classList.toggle('disabled', submitBtn.disabled);
            }
        }

        if (formInputs && formInputs.length > 0) {
            formInputs.forEach(input => {
                input.addEventListener('input', function() {
                    validateField(input, true);
                    updateSubmitButton();
                });
                input.addEventListener('blur', function() {
                    validateField(input, true);
                });
            });
        }

        // Отправка формы
        consultationForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!validateForm(true)) {
                updateSubmitButton();
                return;
            }

            const formData = new FormData(consultationForm);
            
            // Отправляем исходное сообщение пользователя, сервер объединит параметры
            const data = {
                name: formData.get('name'),
                email: formData.get('email'),
                message: formData.get('message'),
                barrier_params: barrierParams
            };

            BX.ajax.runComponentAction(componentName, 'sendConsultation', {
                mode: 'class',
                signedParameters: signedParameters,
                data: {
                    payload: data
                }
            })
                .then(function(response) {
                    const result = response.data || {};
                    console.log('Response:', result);

                    if (result.success) {
                        closePopup();
                        if (form) {
                            form.reset();
                        }
                        barrierParams = {};
                        showStatusModal('success', 'Ваш запрос успешно отправлен');
                        setSubmitIdle();
                    } else {
                        const errorMessage = result.error || 'Не удалось отправить заявку. Попробуйте позже.';
                        showStatusModal('error', errorMessage);
                        setSubmitIdle();
                    }
                })
                .catch(function(error) {
                    console.error('Error:', error);
                    const message = error?.errors?.[0]?.message || 'Произошла ошибка при отправке формы';
                    showStatusModal('error', message);
                    setSubmitIdle();
                });
        });

        function getFieldLabelText(input) {
            const wrapperLabel = input.closest('label');
            if (wrapperLabel) {
                const labelText = wrapperLabel.querySelector('span');
                if (labelText && labelText.textContent.trim()) {
                    return labelText.textContent.trim();
                }
            }

            if (input.id) {
                const externalLabel = consultationForm.querySelector('label[for="' + input.id + '"]');
                if (externalLabel && externalLabel.textContent.trim()) {
                    return externalLabel.textContent.trim();
                }
            }

            return input.name || '';
        }

        function setFieldError(element, message) {
            const field = element.closest('.barrier-popup__field');
            if (!field) {
                return;
            }

            let error = field.querySelector('.barrier-popup__error');
            if (!error) {
                error = document.createElement('div');
                error.className = 'barrier-popup__error';
                field.appendChild(error);
            }

            error.textContent = message;
            element.classList.add('barrier-popup__input--error');
        }

        function clearFieldError(element) {
            const field = element.closest('.barrier-popup__field');
            if (!field) {
                return;
            }

            const error = field.querySelector('.barrier-popup__error');
            if (error) {
                error.remove();
            }

            element.classList.remove('barrier-popup__input--error');
        }

        function clearAllFieldErrors() {
            if (!formInputs) {
                return;
            }

            formInputs.forEach(function(input) {
                clearFieldError(input);
            });
        }

        function setSubmitIdle() {
            if (!submitBtn) {
                return;
            }
            submitBtn.disabled = false;
            submitBtn.classList.add('disabled')
        }

        function showStatusModal(type, message) {
            if (!statusModal || !statusMessage || !statusTitle) {
                return;
            }

            statusModal.classList.add('barrier-status--active');
            statusModal.classList.toggle('barrier-status--error', type === 'error');
            statusModal.setAttribute('aria-hidden', 'false');
            statusTitle.textContent = type === 'error' ? 'Ошибка' : 'Спасибо за обращение';
            statusMessage.textContent = message;
            document.body.style.overflow = 'hidden';

            if (statusCloseBtn) {
                statusCloseBtn.focus();
            }
        }

        function hideStatusModal() {
            if (!statusModal) {
                return;
            }

            statusModal.classList.remove('barrier-status--active', 'barrier-status--error');
            statusModal.setAttribute('aria-hidden', 'true');

            if (!popup.classList.contains('barrier-popup--active')) {
                document.body.style.overflow = '';
            } else {
                document.body.style.overflow = 'hidden';
            }
        }

        const $widthSlider = $('.bc__width-slider-input');
        const $widthValue = $('.bc__width-slider-value');
        const $widthTrack = $('.bc__width-slider-track');
        const $heightRadios = $('.bc__height-radio');

                // Функция для получения значения ширины проезда по длине шлагбаума
        function getWidthByHeight(height) {
            const heightNum = parseFloat(height);
            // Значение сегмента напрямую соответствует значению слайдера
            return heightNum;
        }

        function updateSlider(value) {
        const min = parseFloat($widthSlider.attr('min'));
        const max = parseFloat($widthSlider.attr('max'));
        const percentage = ((value - min) / (max - min)) * 100;
        
        $widthValue.text(value.toFixed(1));
        $widthTrack.css('--slider-percentage', percentage + '%');
        $widthValue.css('left', percentage + '%');
        
        // Добавляем/удаляем классы для крайних значений
        $widthTrack.removeClass('bc__width-slider-track--min bc__width-slider-track--max');
        
        if (value <= min) {
            $widthTrack.addClass('bc__width-slider-track--min');
            } else if (value >= max) {
                $widthTrack.addClass('bc__width-slider-track--max');
            }
        }

        // Обработчик изменения слайдера (только обновляет отображение, не влияет на segments)
        $widthSlider.on('input', function() {
            const value = parseFloat($(this).val());
            updateSlider(value);
        });

        // Обработчик изменения сегмента длины шлагбаума (обновляет слайдер)
        $heightRadios.on('change', function() {
            const height = parseFloat($(this).val());
            const width = getWidthByHeight(height);
            
            // Обновляем слайдер
            $widthSlider.val(width);
            updateSlider(width);
        });

        // Инициализация при загрузке
        const initialValue = parseFloat($widthSlider.val());
        updateSlider(initialValue);

        // Обновление при изменении размера окна
        $(window).on('resize', function() {
            const value = parseFloat($widthSlider.val());
            updateSlider(value);
        });
    }

    BX.ready(initBarrierConfigurator);
})();

