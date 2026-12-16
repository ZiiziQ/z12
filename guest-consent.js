(() => {
  const key = 'z12-visit-recorded';
  if (sessionStorage.getItem(key)) return;

  const sendVisit = async (position = null, consent = false) => {
    const form = new FormData();
    form.append('csrf', document.querySelector('meta[name="csrf-token"]')?.content || '');
    form.append('location_consent', consent ? '1' : '0');
    form.append('platform', navigator.userAgentData?.platform || navigator.platform || '');
    form.append('language', navigator.language || '');
    form.append('timezone', Intl.DateTimeFormat().resolvedOptions().timeZone || '');
    form.append('screen_width', String(window.screen.width || 0));
    form.append('screen_height', String(window.screen.height || 0));
    if (position) {
      form.append('latitude', String(position.coords.latitude));
      form.append('longitude', String(position.coords.longitude));
    }
    const response = await fetch('track_visit.php', {method: 'POST', body: form, credentials: 'same-origin'});
    if (!response.ok) throw new Error('Nie udalo sie zapisac informacji o wizycie.');
    sessionStorage.setItem(key, '1');
  };

  const ask = document.createElement('section');
  ask.className = 'privacy-notice';
  ask.setAttribute('aria-label', 'Informacja o danych odwiedzajacych');
  ask.innerHTML = '<div><strong>Informacja o prywatnosci</strong><p>Po wyborze zapisujemy podstawowe dane techniczne przegladarki. Wspolrzedne sa opcjonalne i wymagaja Twojej zgody oraz zgody przegladarki.</p></div><div class="privacy-actions"><button type="button" class="btn btn-sm btn-outline-secondary" data-choice="no">Zapisz bez lokalizacji</button><button type="button" class="btn btn-sm btn-primary" data-choice="yes">Zapisz z lokalizacja</button></div>';
  document.body.appendChild(ask);

  ask.addEventListener('click', async event => {
    const button = event.target.closest('button[data-choice]');
    if (!button) return;
    button.disabled = true;
    try {
      if (button.dataset.choice === 'yes' && navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
          position => sendVisit(position, true).then(() => ask.remove()).catch(showError),
          () => sendVisit().then(() => ask.remove()).catch(showError),
          {timeout: 10000, maximumAge: 60000}
        );
      } else {
        await sendVisit();
        ask.remove();
      }
    } catch (error) {
      button.disabled = false;
      showError(error);
    }
  });

  function showError(error) {
    const message = document.createElement('small');
    message.className = 'text-danger d-block mt-2';
    message.textContent = error.message;
    ask.querySelector('div').appendChild(message);
  }
})();
