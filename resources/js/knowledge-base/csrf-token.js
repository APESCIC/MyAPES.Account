const readCookie = (name, doc) => {
  const escaped = name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const match = doc.cookie.match(new RegExp(`(?:^|; )${escaped}=([^;]*)`));

  return match ? decodeURIComponent(match[1]) : '';
};

export const readCsrfToken = (doc = document) =>
  doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
  ?? doc.querySelector('input[name="_token"]')?.value
  ?? readCookie('XSRF-TOKEN', doc)
  ?? '';