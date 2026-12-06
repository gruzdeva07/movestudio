'use strict';

document.documentElement.classList.add('js');

const menu = document.querySelector('.menu-toggle');
const nav = document.querySelector('#site-nav');
function closeMenu() {
    nav.classList.remove('open');
    menu.setAttribute('aria-expanded', 'false');
}
if (menu && nav) {
    menu.addEventListener('click', () => {
        menu.setAttribute('aria-expanded', String(nav.classList.toggle('open')));
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && nav.classList.contains('open')) {
            closeMenu();
            menu.focus();
        }
    });
}

const form = document.querySelector('#booking-form');
if (form) {
    const service = form.elements.service;
    const master = form.elements.master;
    const date = form.elements.date;
    const time = form.elements.time;
    const submit = form.querySelector('button[type="submit"]');
    const message = document.querySelector('#slot-message');
    const fields = [service, master, date];
    let controller;
    let previousTime = form.dataset.selectedTime;

    document.querySelector('#slot-field').hidden = false;
    message.hidden = false;
    time.required = true;

    function resetTimes(placeholder) {
        time.replaceChildren(new Option(placeholder, ''));
        time.disabled = true;
        submit.disabled = true;
    }

    async function loadTimes() {
        if (controller) controller.abort();
        if (fields.some(field => !field.value) || !date.checkValidity()) {
            resetTimes('Выберите параметры записи');
            message.textContent = 'Укажите услугу, мастера и дату, чтобы увидеть свободное время.';
            return;
        }
        const request = new AbortController();
        controller = request;
        resetTimes('Загружаем время…');
        message.textContent = 'Проверяем расписание.';
        const params = new URLSearchParams({service: service.value, master: master.value, date: date.value});
        try {
            const response = await fetch('api/slots.php?' + params, {signal: request.signal});
            if (!response.ok) throw new Error('Schedule unavailable');
            const result = await response.json();
            if (request.signal.aborted) return;
            if (result.slots.length === 0) {
                resetTimes('Свободного времени нет');
                message.textContent = 'Выберите другую дату или мастера.';
                return;
            }
            time.replaceChildren(new Option('Выберите время', ''));
            result.slots.forEach(slot => time.add(new Option(slot, slot)));
            if (result.slots.includes(previousTime)) time.value = previousTime;
            previousTime = '';
            time.disabled = false;
            submit.disabled = false;
            message.textContent = 'Длительность — ' + result.minutes + ' мин. Время московское.';
        } catch (error) {
            if (request.signal.aborted) return;
            resetTimes('Расписание недоступно');
            message.textContent = 'Попробуйте изменить дату или обновить страницу.';
        }
    }

    fields.forEach(field => field.addEventListener('change', loadTimes));
    loadTimes();
}
