/**
 * Lector de RUN chileno desde código QR.
 *
 * Decodifica un código QR (cámara o imagen) con jsQR y extrae desde el
 * contenido un RUN/RUT chileno válido (dígito verificador correcto según
 * módulo 11), sin importar el formato exacto en que el documento lo haya
 * codificado (con puntos, con o sin guión, junto a otros campos, etc.).
 */

/** Calcula el dígito verificador de un RUN a partir de su cuerpo numérico. */
function computeCheckDigit(body) {
  let sum = 0;
  let multiplier = 2;
  for (let i = body.length - 1; i >= 0; i--) {
    sum += Number(body[i]) * multiplier;
    multiplier = multiplier === 7 ? 2 : multiplier + 1;
  }
  const remainder = 11 - (sum % 11);
  if (remainder === 11) return "0";
  if (remainder === 10) return "K";
  return String(remainder);
}

/** Normaliza un RUN a formato "12345678-9" (sin puntos, DV en mayúscula). */
function normalizeRun(body, dv) {
  return `${body}-${dv.toUpperCase()}`;
}

/** true si el dígito verificador entregado corresponde al cuerpo del RUN. */
function isValidRun(body, dv) {
  if (!/^\d{7,8}$/.test(body)) return false;
  return computeCheckDigit(body) === dv.toUpperCase();
}

/**
 * Busca en un texto arbitrario (contenido crudo del QR) todos los
 * candidatos a RUN chileno y devuelve los que tienen DV válido, en el
 * orden en que aparecen en el texto.
 */
function findValidRuns(text) {
  const found = [];
  const seen = new Set();

  const addIfValid = (body, dv) => {
    if (!isValidRun(body, dv)) return;
    const normalized = normalizeRun(body, dv);
    if (seen.has(normalized)) return;
    seen.add(normalized);
    found.push(normalized);
  };

  // Formato con guión explícito, con o sin puntos de miles:
  // 12.345.678-9 / 12345678-9 / 1234567-8
  const withDash = /\b(\d{1,2}\.?\d{3}\.?\d{3}|\d{7})-([0-9kK])\b/g;
  let m;
  while ((m = withDash.exec(text)) !== null) {
    addIfValid(m[1].replace(/\./g, ""), m[2]);
  }

  // Formato sin separador entre cuerpo y DV: 8 o 9 caracteres seguidos
  // (algunos generadores de QR omiten el guión).
  const glued = /\b(\d{7,8})([0-9kK])\b/g;
  while ((m = glued.exec(text)) !== null) {
    addIfValid(m[1], m[2]);
  }

  return found;
}

/**
 * Extrae "el" RUN desde el contenido de un QR.
 * Devuelve { run, candidates, raw } donde `run` es el string del primer
 * RUN válido encontrado (o null si no se encontró ninguno) y `candidates`
 * lista todos los RUN válidos detectados, por si el texto trae más de uno
 * (por ejemplo, RUN de la persona + RUN de la institución emisora).
 */
function extractRun(rawText) {
  const text = (rawText ?? "").trim();
  const candidates = findValidRuns(text);
  return {
    raw: text,
    run: candidates[0] ?? null,
    candidates,
  };
}

if (typeof module !== "undefined" && module.exports) {
  module.exports = { extractRun, isValidRun, computeCheckDigit, normalizeRun };
}
