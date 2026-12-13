'use strict';

const menu = document.querySelector('.menu-button');
const navigation = document.querySelector('#navigation');
menu.addEventListener('click', () => {
    menu.setAttribute('aria-expanded', String(navigation.classList.toggle('is-open')));
});

const booking = document.querySelector('#booking');
if (booking) {
    const room = booking.elements.room;
    const date = booking.elements.date;
    const start = booking.elements.start;
    const end = booking.elements.end;
    const hoursText = document.querySelector('#booking-hours');
    const total = document.querySelector('#booking-total');
    let availability = null;
    let request = null;

    function updateTotal() {
        total.textContent = '';
        if (!availability || !start.value || !end.value || Number(end.value) <= Number(start.value)) return;
        const open = new Set(availability.hours.filter(item => item.available).map(item => item.hour));
        for (let hour = Number(start.value); hour < Number(end.value); hour++) {
            if (!open.has(hour)) {
                total.textContent = 'Выбранный интервал включает недоступный час.';
                return;
            }
        }
        const amount = (Number(end.value) - Number(start.value)) * Number(availability.hourly_rate);
        total.textContent = 'Итого: ' + new Intl.NumberFormat('ru-RU').format(amount) + ' ₽';
    }

    async function refresh() {
        request?.abort();
        availability = null;
        total.textContent = '';
        if (!date.value || !room.value) {
            hoursText.textContent = 'Выберите зал и дату для просмотра расписания.';
            return;
        }
        request = new AbortController();
        const signal = request.signal;
        const parameters = new URLSearchParams({resource: 'hours', room: room.value, date: date.value});
        hoursText.textContent = 'Загрузка расписания…';
        try {
            const response = await fetch('api.php?' + parameters, {signal});
            const data = await response.json();
            if (signal.aborted) return;
            if (!response.ok) throw new Error(data.error);
            availability = data;
            const open = data.hours.filter(item => item.available).map(item => String(item.hour).padStart(2, '0') + ':00');
            hoursText.textContent = open.length ? 'Свободные часы: ' + open.join(', ') : 'Свободных часов нет.';
            updateTotal();
        } catch (error) {
            if (!signal.aborted) hoursText.textContent = 'Расписание временно недоступно.';
        }
    }

    [room, date].forEach(field => field.addEventListener('change', () => {
        start.value = '';
        end.value = '';
        refresh();
    }));
    [start, end].forEach(field => field.addEventListener('input', updateTotal));
    refresh();
}

