// Nœud « Contrôler la réponse » : tout nombre, montant, mois ou adresse web absent des faits fait rejeter la phrase.
const { langue, question, contexte } = $('Lire le contexte').first().json;
const texte = String($json.message?.content ?? '').replace(/[*_#`]/g, '').trim();
const faits = contexte + ' ' + question;

const chiffres = t => t.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
// Un chiffre collé à une lettre latine est de l'arabizi (7adhir), pas un nombre. « 16h » et « 8h30 » restent des heures.
const nombres = t => (chiffres(t).replace(/(\d)\s*h\s*(\d\d)?\b/gi, (_, a, b) => `${a}:${b || '00'} `).match(/(?<![A-Za-zÀ-ÿ\d])\d+(?![A-Za-zÀ-ÿ\d])/g) || []).map(Number);
const montants = t => [...chiffres(t).matchAll(/(\d+(?:[.,]\d+)?)\s*(dinars?|dt|tnd|millimes?|mellim|millim|دينارات|دينار|دنانير|دينارًا|مليمات|مليم|مليما)/giu)]
  .map(m => parseFloat(m[1].replace(',', '.')) + (/^(m|مل)/i.test(m[2]) ? 'm' : 'd'));
const MOIS = [['janvier', 'جانفي', 'يناير'], ['février', 'فيفري', 'فبراير'], ['mars', 'مارس'], ['avril', 'أفريل', 'أبريل'], ['mai', 'ماي', 'مايو'], ['juin', 'جوان', 'يونيو'],
  ['juillet', 'جويلية', 'يوليو'], ['août', 'أوت', 'أغسطس'], ['septembre', 'سبتمبر'], ['octobre', 'أكتوبر'], ['novembre', 'نوفمبر'], ['décembre', 'ديسمبر'],
  ['رمضان'], ['محرم'], ['صفر'], ['ربيع'], ['جمادى', 'djoumada'], ['رجب'], ['شعبان'], ['شوال'], ['ذو القعدة'], ['ذو الحجة']];
const mois = t => MOIS.flatMap((noms, i) => noms.some(n => new RegExp(`(?<!\\p{L})(?:و|في|ل)?${n}(?!\\p{L})`, 'iu').test(t)) ? [i] : []);
const absents = (f, permis = faits) => { const p = new Set(f(permis)); return f(texte).filter(x => !p.has(x)); };

const arabes = (texte.match(/\p{Script=Arabic}/gu) || []).length;
const latines = (texte.match(/\p{Script=Latin}/gu) || []).length;
const attenduArabe = langue === 'ar' || langue === 'derja';

let controle = 'ok';
if (texte === '' || $json.done_reason === 'length') controle = 'vide ou coupée';
else if (absents(nombres).length) controle = 'nombre absent des faits : ' + absents(nombres).join(', ');
else if (absents(montants, contexte).length) controle = 'montant absent des faits : ' + absents(montants, contexte).join(', ');
else if (absents(mois).length) controle = 'mois absent des faits';
else if (/https?:|www\./i.test(texte)) controle = 'adresse web';
else if (attenduArabe !== arabes > latines) controle = 'mauvaise langue';
return [{ json: { reponse: texte, controle } }];
