const form = document.getElementById('search');
let timer;
let request;

async function search() {
  clearTimeout(timer);

  const params = new URLSearchParams();
  for (const [name, value] of new FormData(form)) {
    if (value.trim()) params.set(name, value.trim());
  }
  const url = params.size ? '?' + params : './';

  request?.abort();
  request = new AbortController();

  try {
    const response = await fetch(url, { signal: request.signal });
    if (!response.ok) throw new Error(response.status);
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    if (!page.getElementById('search')) {
      location.href = url;
      return;
    }
    for (const id of ['banner', 'results']) {
      document.getElementById(id).innerHTML = page.getElementById(id).innerHTML;
    }
    document.title = page.title;
    history.replaceState(null, '', url);
  } catch (error) {
    if (error.name !== 'AbortError') location.href = url;
  }
}

if (form) {
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    search();
  });
  form.addEventListener('change', search);
  form.elements.q.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(search, 250);
  });
}
