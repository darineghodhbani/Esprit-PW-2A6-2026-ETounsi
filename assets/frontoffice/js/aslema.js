// Bulle Aslema : la carte officielle d'abord, la phrase d'explication ensuite. Tout texte reçu passe par textContent.
// Le citoyen choisit la langue d'Aslema (français ou arabe/derja), peut parler au micro et entendre la réponse.
(() => {
    const racine = document.getElementById('aslema');
    if (!racine) return;
    const TOUS = JSON.parse(racine.dataset.textes);
    const panneau = racine.querySelector('.aslema-panneau');
    const ouvrir = racine.querySelector('.aslema-ouvrir');
    const fil = racine.querySelector('.aslema-fil');
    const formulaire = racine.querySelector('.aslema-saisie');
    const champ = formulaire.elements.question;
    const envoyer = formulaire.querySelector('.aslema-envoyer');
    const micro = formulaire.querySelector('.aslema-micro');
    const boutonVoix = racine.querySelector('.aslema-voix');
    let occupe = false;

    const memoire = {
        lire: (cle, stockage = localStorage) => { try { return stockage.getItem(cle); } catch { return null; } },
        ecrire: (cle, valeur, stockage = localStorage) => { try { stockage.setItem(cle, valeur); } catch { /* navigation privée */ } },
    };

    // ---------- Langue d'Aslema ----------
    // Sans choix du citoyen, la bulle suit la langue du site et la réponse suit la langue de la question (comme avant).
    let choix = ['fr', 'ar'].includes(memoire.lire('aslemaLangue')) ? memoire.lire('aslemaLangue') : null;
    let langue = choix || racine.dataset.langueSite;
    const T = new Proxy({}, { get: (_, cle) => TOUS[langue][cle] });

    const element = (balise, classe, texte, parent) => {
        const n = document.createElement(balise);
        if (classe) n.className = classe;
        if (texte !== undefined) n.textContent = texte;
        if (parent) parent.append(n);
        return n;
    };
    const descendre = () => { fil.scrollTop = fil.scrollHeight; };

    const appliquerLangue = () => {
        panneau.lang = langue;
        panneau.dir = langue === 'ar' ? 'rtl' : 'ltr';
        racine.querySelectorAll('[data-texte]').forEach(n => { n.textContent = T[n.dataset.texte]; });
        racine.querySelectorAll('[data-label]').forEach(n => {
            n.setAttribute('aria-label', T[n.dataset.label]);
            if (n.hasAttribute('title')) n.title = T[n.dataset.label];
        });
        if (!ecoute) champ.placeholder = T.placeholder;
        racine.querySelectorAll('[data-langue]').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.langue === langue)));
        const exemples = fil.querySelector('.aslema-exemples');
        if (exemples) {
            exemples.replaceChildren();
            for (const t of T.exemples) element('button', 'aslema-puce', t, exemples).type = 'button';
        }
    };
    racine.querySelectorAll('[data-langue]').forEach(b => b.addEventListener('click', () => {
        choix = langue = b.dataset.langue;
        memoire.ecrire('aslemaLangue', choix);
        if (reco) reco.abort();
        appliquerLangue();
    }));

    // ---------- Ouvrir, fermer ----------
    const basculer = ouvert => {
        panneau.hidden = !ouvert;
        racine.classList.toggle('est-ouvert', ouvert);
        racine.classList.remove('salue');
        ouvrir.setAttribute('aria-expanded', String(ouvert));
        if (ouvert) { champ.focus(); descendre(); }
        else { arreterVoix(); if (reco) reco.abort(); ouvrir.focus(); }
    };
    ouvrir.addEventListener('click', () => { basculer(true); afficherNouvelles(); });
    racine.querySelector('.aslema-fermer').addEventListener('click', () => basculer(false));
    racine.addEventListener('keydown', e => { if (e.key === 'Escape' && !panneau.hidden) basculer(false); });

    // Le robot salue une fois par visite, puis se fait discret.
    if (!memoire.lire('aslemaSalue', sessionStorage)) {
        memoire.ecrire('aslemaSalue', '1', sessionStorage);
        setTimeout(() => { if (panneau.hidden) racine.classList.add('salue'); }, 900);
        setTimeout(() => racine.classList.remove('salue'), 7400);
    }

    const appeler = async (page, donnees) => {
        const corps = new URLSearchParams({ csrf: racine.dataset.csrf, ...donnees });
        const r = await fetch('index.php?page=' + page, { method: 'POST', body: corps, credentials: 'same-origin' });
        if (!(r.headers.get('Content-Type') || '').includes('json')) throw new Error(await r.text());
        const j = await r.json();
        if (!r.ok) throw Object.assign(new Error(j.erreur), { lisible: true });
        return j;
    };

    const afficherCarte = (carte, sens) => {
        const boite = element('div', 'aslema-carte', undefined, fil);
        boite.dir = sens;
        boite.dataset.module = carte.module;
        element('h3', '', carte.titre, boite);
        if (carte.lignes.length) {
            const liste = element('dl', '', undefined, boite);
            for (const [nom, valeur] of carte.lignes) {
                const ligne = element('div', '', undefined, liste);
                if (nom) element('dt', '', nom, ligne);
                element('dd', '', valeur, ligne);
            }
        }
        const pied = element('div', 'aslema-pied', undefined, boite);
        if (carte.action) element('a', 'aslema-action', carte.action.texte, pied).href = carte.action.url;
        if (carte.lignes.length) element('small', '', carte.source, pied);
    };

    // Transmet la question à l'administration concernée ; la réponse de l'agent revient plus tard dans « Du nouveau ».
    const afficherAgent = id => {
        const zone = element('div', 'aslema-agent', undefined, fil);
        const b = element('button', '', T.agent, zone);
        b.type = 'button';
        b.addEventListener('click', async () => {
            b.disabled = true;
            try {
                const r = await appeler('aslema-agent', { id_message: id });
                zone.replaceWith(Object.assign(element('p', 'aslema-bulle'), { textContent: r.reponse, dir: 'auto' }));
            } catch (erreur) {
                zone.textContent = erreur.lisible ? erreur.message : T.panne;
            }
            descendre();
        });
    };

    const afficherAvis = id => {
        const zone = element('div', 'aslema-avis', undefined, fil);
        for (const [valeur, nom] of [['1', T.utile], ['0', T.inutile]]) {
            const b = element('button', '', nom, zone);
            b.type = 'button';
            b.addEventListener('click', async () => {
                try {
                    await appeler('aslema-avis', { id_message: id, utile: valeur });
                    zone.textContent = T.merci;
                    if (valeur === '0') { afficherAgent(id); descendre(); }
                } catch { zone.textContent = T.panne; }
            });
        }
    };

    // Nouvelles du citoyen connecté : un compteur sur le bouton, puis une carte à l'ouverture.
    let nouvelles = [];
    const afficherNouvelles = () => {
        if (!nouvelles.length) return;
        const boite = element('div', 'aslema-carte aslema-nouvelles', undefined, fil);
        element('h3', '', T.nouveautes, boite);
        const liste = element('dl', '', undefined, boite);
        for (const n of nouvelles) {
            const ligne = element('div', '', undefined, liste);
            ligne.dataset.module = n.module;
            element('dt', '', n.titre + ' · ' + n.date, ligne);
            const dd = element('dd', '', n.texte, ligne);
            if (n.url) {
                dd.append(' ');
                element('a', '', T.voir, dd).href = n.url;
            }
        }
        const jusqua = String(Math.max(...nouvelles.map(n => n.id)));
        nouvelles = [];
        ouvrir.querySelector('.aslema-badge')?.remove();
        appeler('aslema-lues', { jusqua }).catch(() => {});
        descendre();
    };

    // Citoyen connecté : la conversation des dernières 24 heures revient, puis les nouvelles.
    if (racine.dataset.connecte === '1') {
        appeler('aslema-historique', {}).then(r => {
            if (!r.elements.length) return;
            const repere = element('p', 'aslema-repere', T.historique);
            fil.querySelector('.aslema-exemples')?.after(repere);
            let apres = repere;
            const placer = n => { apres.after(n); apres = n; };
            for (const el of r.elements) {
                if (el.genre === 'carte' && el.contenu) {
                    afficherCarte(el.contenu, el.sens);
                    placer(fil.lastElementChild);
                } else if (el.genre === 'moi' || el.genre === 'bot') {
                    const b = element('p', el.genre === 'moi' ? 'aslema-bulle aslema-moi' : 'aslema-bulle', el.contenu);
                    b.dir = el.sens === 'auto' ? 'auto' : el.sens;
                    placer(b);
                }
            }
            descendre();
        }).catch(() => {}).finally(() => {
            appeler('aslema-nouveautes', { langue }).then(r => {
                nouvelles = r.nouveautes;
                if (!nouvelles.length) return;
                const badge = element('span', 'aslema-badge', String(nouvelles.length), ouvrir);
                badge.setAttribute('aria-label', nouvelles.length + ' ' + T.badge);
                if (!panneau.hidden) afficherNouvelles();
            }).catch(() => {});
        });
    }

    const afficherPuces = textes => {
        if (!textes.length) return;
        const zone = element('div', 'aslema-puces', undefined, fil);
        element('span', '', T.aussi, zone);
        for (const t of textes) element('button', 'aslema-puce', t, zone).type = 'button';
    };
    const signaler = texte => { element('p', 'aslema-info', texte, fil); descendre(); };

    // ---------- Voix : Aslema lit sa réponse ----------
    const synthese = window.speechSynthesis;
    let voixToujours = memoire.lire('aslemaVoix') === '1';
    const voixPour = sens => {
        const prefixe = sens === 'rtl' ? 'ar' : 'fr';
        const voix = synthese.getVoices().filter(v => v.lang.toLowerCase().startsWith(prefixe));
        return voix.find(v => /tn/i.test(v.lang)) || voix.find(v => /natural|online/i.test(v.name)) || voix[0] || null;
    };
    const arreterVoix = () => { if (synthese) synthese.cancel(); racine.classList.remove('parle'); };
    let voixAbsenteDite = false;
    const lire = (texte, sens) => {
        if (!synthese || !texte) return;
        const voix = voixPour(sens);
        if (!voix) {
            if (!voixAbsenteDite) { voixAbsenteDite = true; signaler(T.voixAbsente); }
            return;
        }
        arreterVoix();
        const phrase = new SpeechSynthesisUtterance(texte.replace(/https?:\/\/\S+/g, ''));
        phrase.voice = voix;
        phrase.lang = voix.lang;
        phrase.onend = phrase.onerror = () => racine.classList.remove('parle');
        racine.classList.add('parle');
        synthese.speak(phrase);
    };
    if (synthese) {
        synthese.getVoices();   // certaines voix se chargent seulement après ce premier appel
        boutonVoix.hidden = false;
        boutonVoix.setAttribute('aria-pressed', String(voixToujours));
        boutonVoix.addEventListener('click', () => {
            voixToujours = !voixToujours;
            memoire.ecrire('aslemaVoix', voixToujours ? '1' : '0');
            boutonVoix.setAttribute('aria-pressed', String(voixToujours));
            if (!voixToujours) arreterVoix();
        });
    }

    // ---------- Micro : la parole du citoyen s'écrit dans le champ, puis part comme une question ----------
    const Reconnaissance = window.SpeechRecognition || window.webkitSpeechRecognition;
    let reco = null;
    let ecoute = false;
    const etatMicro = actif => {
        ecoute = actif;
        racine.classList.toggle('ecoute', actif);
        micro.setAttribute('aria-pressed', String(actif));
        micro.dataset.label = actif ? 'microStop' : 'micro';
        micro.setAttribute('aria-label', T[micro.dataset.label]);
        micro.title = T[micro.dataset.label];
        champ.placeholder = actif ? T.ecoute : T.placeholder;
    };
    const ecouter = () => {
        if (occupe) return;
        arreterVoix();
        let entendu = '';
        reco = new Reconnaissance();
        reco.lang = langue === 'ar' ? 'ar-TN' : 'fr-FR';
        reco.interimResults = true;
        reco.maxAlternatives = 1;
        reco.onstart = () => etatMicro(true);
        reco.onresult = e => {
            entendu = Array.from(e.results, r => r[0].transcript).join('');
            champ.value = entendu;
        };
        reco.onerror = e => {
            if (e.error === 'not-allowed' || e.error === 'service-not-allowed') signaler(T.microRefuse);
            else if (e.error === 'no-speech') signaler(T.microRien);
            else if (e.error !== 'aborted') signaler(T.panne);
        };
        reco.onend = () => {
            etatMicro(false);
            reco = null;
            if (entendu.trim()) demander(entendu, true);
        };
        try { reco.start(); } catch { etatMicro(false); reco = null; }
    };
    if (Reconnaissance) {
        micro.hidden = false;
        micro.addEventListener('click', () => (reco ? reco.stop() : ecouter()));
    }

    // ---------- Question ----------
    const demander = async (question, parVoix = false) => {
        question = question.trim();
        if (occupe || !question) return;
        occupe = envoyer.disabled = micro.disabled = true;
        element('p', 'aslema-bulle aslema-moi', question, fil).dir = 'auto';
        champ.value = '';
        const bulle = element('p', 'aslema-bulle aslema-attente', T.recherche, fil);
        descendre();
        try {
            const r = await appeler('aslema-question', choix ? { question, langue: choix } : { question });
            if (r.incertain) element('p', 'aslema-bulle', T.incertain, fil);
            if (r.carte) afficherCarte(r.carte, r.sens);
            bulle.textContent = r.besoin_reponse ? T.attente : r.reponse;
            fil.append(bulle);
            descendre();
            if (r.besoin_reponse) {
                const suite = await appeler('aslema-reponse', { id_message: r.id_message });
                bulle.textContent = suite.reponse;
            }
            bulle.dir = r.sens;
            bulle.classList.remove('aslema-attente');
            if (parVoix || voixToujours) lire(bulle.textContent, r.sens);
            afficherPuces(r.suggestions);
            if (r.agent) afficherAgent(r.agent);
            afficherAvis(r.id_message);
        } catch (erreur) {
            bulle.classList.remove('aslema-attente');
            bulle.textContent = erreur.lisible ? erreur.message : T.panne;
        }
        occupe = envoyer.disabled = micro.disabled = false;
        descendre();
    };

    formulaire.addEventListener('submit', e => { e.preventDefault(); demander(champ.value); });
    fil.addEventListener('click', e => {
        const puce = e.target.closest('.aslema-puce');
        if (puce) demander(puce.textContent);
    });
    appliquerLangue();
})();
