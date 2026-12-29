const $ = (selector, root = document) => root.querySelector(selector);
const naira = (amount) => '₦' + amount.toLocaleString('en-NG');

const menuButton = $('.menu-button');
menuButton?.addEventListener('click', () => {
  const open = menuButton.getAttribute('aria-expanded') !== 'true';
  menuButton.setAttribute('aria-expanded', open);
  $('#menu').classList.toggle('open', open);
});

$('[data-swap]')?.addEventListener('click', () => {
  const from = $('#from');
  const to = $('#to');
  [from.value, to.value] = [to.value, from.value];
});

document.querySelectorAll('[data-confirm]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
  });
});

$('[data-print]')?.addEventListener('click', () => print());

/* Seat choice and passenger details */
const booking = $('[data-booking]');
if (booking) {
  const list = $('[data-passengers]', booking);
  const fare = Number(booking.dataset.fare);
  const max = Number(booking.dataset.max);
  const people = JSON.parse(booking.dataset.people);
  const boxes = [...booking.querySelectorAll('.seat input')];

  const refresh = () => {
    const chosen = boxes.filter((box) => box.checked);
    const seats = chosen.map((box) => box.value);

    list.querySelectorAll('fieldset').forEach((card) => {
      if (!seats.includes(card.dataset.seat)) card.remove();
    });
    seats.forEach((seat, index) => {
      if ($(`[data-seat="${seat}"]`, list)) return;
      const card = $('#passenger').content.cloneNode(true).firstElementChild;
      card.dataset.seat = seat;
      $('legend', card).textContent = `Seat ${seat}`;
      card.querySelectorAll('input').forEach((input) => {
        const key = input.dataset.key;
        input.id = `person-${seat}-${key}`;
        input.previousElementSibling.htmlFor = input.id;
        input.name = `people[${seat}][${key}]`;
        input.value = people[seat]?.[key] ?? '';
        input.addEventListener('input', () => { (people[seat] ??= {})[key] = input.value; });
      });
      list.insertBefore(card, list.children[index] ?? null);
    });

    boxes.forEach((box) => {
      box.closest('.seat').classList.toggle('blocked', !box.checked && !box.disabled && chosen.length >= max);
    });
    $('[data-empty]', booking).hidden = chosen.length > 0;
    $('[data-count]', booking).textContent = chosen.length
      ? `${chosen.length} ${chosen.length === 1 ? 'seat' : 'seats'}` : 'No seats chosen';
    $('[data-total]', booking).textContent = naira(fare * chosen.length);
  };

  boxes.forEach((box) => box.addEventListener('change', () => {
    if (boxes.filter((other) => other.checked).length > max) box.checked = false;
    refresh();
  }));

  booking.addEventListener('submit', (event) => {
    if (!boxes.some((box) => box.checked)) {
      event.preventDefault();
      boxes.find((box) => !box.disabled)?.focus();
      $('[data-empty]', booking).classList.add('attention');
    }
  });

  setInterval(async () => {
    if (document.hidden) return;
    try {
      const reply = await fetch(`seats.php?id=${booking.dataset.trip}`);
      if (!reply.ok) return;
      const taken = await reply.json();
      const lost = [];
      boxes.forEach((box) => {
        const gone = taken.includes(Number(box.value));
        if (gone && box.checked) {
          lost.push(box.value);
          box.checked = false;
        }
        box.disabled = gone;
      });
      if (lost.length) {
        const message = $('[data-lost]', booking);
        message.textContent = `Someone just took seat ${lost.join(' and ')}. Please choose another.`;
        message.hidden = false;
      }
      refresh();
    } catch { /* The server checks seats again when the form is sent. */ }
  }, 15000);

  refresh();
}

/* Time left to pay */
const countdown = $('[data-countdown]');
if (countdown) {
  const end = Date.now() + Number(countdown.dataset.countdown) * 1000;
  const tick = () => {
    const left = Math.round((end - Date.now()) / 1000);
    if (left < 0) return location.reload();
    countdown.textContent = ` (${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')} left)`;
    setTimeout(tick, 1000);
  };
  tick();
}

/* Sales chart tooltip */
const chart = $('[data-chart]');
if (chart) {
  const tip = $('.tip', chart);
  chart.querySelectorAll('.hit').forEach((bar) => {
    const show = () => {
      tip.textContent = bar.getAttribute('aria-label');
      tip.hidden = false;
      const box = bar.getBoundingClientRect();
      const frame = chart.getBoundingClientRect();
      const x = box.left - frame.left + box.width / 2 - tip.offsetWidth / 2;
      tip.style.left = `${Math.max(0, Math.min(x, frame.width - tip.offsetWidth))}px`;
    };
    bar.addEventListener('pointerenter', show);
    bar.addEventListener('focus', show);
    bar.addEventListener('pointerleave', () => { tip.hidden = true; });
    bar.addEventListener('blur', () => { tip.hidden = true; });
  });
}
