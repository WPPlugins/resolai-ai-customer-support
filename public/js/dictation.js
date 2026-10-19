(function () {
    'use strict';

    // Dictation: the visitor speaks and the text lands in the message box, ready to edit and send.
    // The recording is sent in short pieces while they talk, cut at a pause, so text shows every few seconds.

    const mic = document.getElementById('wpreplai-mic');
    if (!mic || !window.MediaRecorder || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return;

    const t      = wpreplaiChat.texts;
    const limit  = wpreplaiDictation.limit;
    const form   = document.getElementById('wpreplai-form');
    const input  = document.getElementById('wpreplai-input');
    const box    = document.getElementById('wpreplai-dictate');
    const heard  = box.querySelector('.wr-dictate-heard');
    const clock  = box.querySelector('.wr-dictate-clock');
    const wave   = box.querySelector('.wr-wave');
    const bars   = Array.from(wave.children);
    const warn   = document.getElementById('wpreplai-dictate-warn');
    const note   = document.getElementById('wpreplai-mic-note');
    const mime   = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg'].find(type => MediaRecorder.isTypeSupported(type)) || '';

    let stream, audio, meter, recorder, timer, startedAt, pieceAt, quietSince;
    let pieces = [];  // One promise per piece, in order, each resolving to its text
    let texts  = [];
    let active = false;
    let failed = false;
    let held   = false; // Started by holding Space
    let holdTimer, stopOnStart;

    mic.hidden = false;

    const clockText = secs => Math.floor(secs / 60) + ':' + String(Math.floor(secs % 60)).padStart(2, '0');

    function showNote(text) {
        note.querySelector('span').textContent = text;
        note.hidden = false;
    }
    note.querySelector('button').addEventListener('click', () => { note.hidden = true; });

    function begin() {
        if (active || input.disabled) return;
        note.hidden = true;
        stopOnStart = false;

        navigator.mediaDevices.getUserMedia({ audio: true })
            .then(start)
            .catch(() => {
                held = false;
                showNote(t.mic_blocked);
            });
    }

    mic.addEventListener('click', begin);

    // With a mouse and keyboard: hold Space in the empty message box to talk, and let go to finish.
    // With text in the box, Space types as usual.
    if (window.matchMedia('(pointer: fine)').matches) {
        mic.title = t.dictate_hold;

        input.addEventListener('keydown', e => {
            if (e.code !== 'Space' || e.repeat || input.value !== '' || active || input.disabled) return;
            e.preventDefault();
            holdTimer = setTimeout(() => {
                holdTimer = null;
                held = true;
                begin();
            }, 250);
        });

        // While Space is down, keep the page from scrolling and the box from filling with spaces
        document.addEventListener('keydown', e => {
            if (e.code === 'Space' && (held || holdTimer)) e.preventDefault();
        }, true);

        const release = () => {
            if (holdTimer) {
                clearTimeout(holdTimer);
                holdTimer = null;
            }
            if (!held) return;
            held = false;
            if (recorder) done();
            else stopOnStart = true; // Still waiting for the microphone
        };
        document.addEventListener('keyup', e => { if (e.code === 'Space') release(); });
        window.addEventListener('blur', release);
    }

    function start(s) {
        stream = s;
        active = true;
        failed = false;
        pieces = [];
        texts  = [];
        heard.textContent = '';
        startedAt = Date.now();

        // Loudness, to cut pieces at a pause instead of in the middle of a word
        try {
            audio = new (window.AudioContext || window.webkitAudioContext)();
            meter = audio.createAnalyser();
            meter.fftSize = 512;
            audio.createMediaStreamSource(stream).connect(meter);
        } catch (e) {
            meter = null;
        }

        box.className = 'wr-dictate';
        wave.classList.toggle('is-live', !!meter);
        if (meter) bars.forEach(bar => { bar.style.height = '3px'; });
        box.hidden = false;
        form.classList.add('is-dictating');
        record();
        tick();
        timer = setInterval(tick, 60);
        if (stopOnStart) done();
    }

    function record() {
        const chunks = [];
        const rec = new MediaRecorder(stream, mime ? { mimeType: mime } : {});
        rec.ondataavailable = e => { if (e.data.size) chunks.push(e.data); };
        rec.spoke = !meter; // Pieces with no sound in them are skipped, since speech models make up words for silence
        rec.onstop = () => {
            if ((active || rec.last) && rec.spoke) send(new Blob(chunks, { type: rec.mimeType || mime }));
            if (rec.last) finish();
        };
        rec.start();
        recorder = rec;
        pieceAt = Date.now();
        quietSince = 0;
    }

    // How loud the microphone is right now, 0 for silence
    function loudness() {
        const data = new Uint8Array(meter.fftSize);
        meter.getByteTimeDomainData(data);
        let sum = 0;
        data.forEach(v => { sum += (v - 128) * (v - 128); });
        return Math.sqrt(sum / data.length);
    }

    // The wave shows the last couple of seconds of sound, newest on the right
    function drawWave(level) {
        for (let i = 0; i < bars.length - 1; i++) bars[i].style.height = bars[i + 1].style.height;
        bars[bars.length - 1].style.height = Math.round(3 + Math.min(1, Math.sqrt(level / 40)) * 25) + 'px';
    }

    function tick() {
        const secs = (Date.now() - startedAt) / 1000;
        const left = Math.ceil(limit - secs);
        clock.textContent = clockText(secs) + ' / ' + clockText(limit);

        const ending = left <= 10;
        box.classList.toggle('is-ending', ending);
        form.classList.toggle('is-ending', ending);
        warn.hidden = !ending;
        if (ending) warn.textContent = t.dictate_ending.replace('%1$d', Math.max(left, 0)).replace('%2$s', clockText(limit));

        // At the limit, stop by itself and keep the text
        if (secs >= limit) return done();

        // A new piece after a short pause once 4 seconds are in, or at 10 seconds whatever happens
        const age   = Date.now() - pieceAt;
        const level = meter ? loudness() : 99;
        if (meter) drawWave(level);
        if (level < 4) {
            quietSince = quietSince || Date.now();
        } else {
            quietSince = 0;
            recorder.spoke = true;
        }
        if ((age > 4000 && quietSince && Date.now() - quietSince > 250) || age > 10000) {
            const old = recorder;
            record();
            old.stop();
        }
    }

    function send(blob) {
        if (blob.size < 1000) return; // Too short to hold any speech

        const list = texts; // A new recording starts a new list, so late answers from this one are dropped
        const i = list.length;
        list.push('');

        const body = new FormData();
        body.append('action', 'wpreplai_transcribe');
        body.append('nonce', wpreplaiChat.nonce);
        body.append('session_id', localStorageGet('wpreplai_session'));
        body.append('audio', blob, 'speech.' + (blob.type.indexOf('mp4') !== -1 ? 'm4a' : blob.type.indexOf('ogg') !== -1 ? 'ogg' : 'webm'));

        pieces.push(fetch(wpreplaiChat.ajax_url, { method: 'POST', body: body })
            .then(r => r.json())
            .then(data => {
                if (!data.success) throw new Error();
                list[i] = data.data.text.trim();
                if (active && list === texts) heard.textContent = joined();
            })
            .catch(() => { failed = true; }));
    }

    function localStorageGet(key) { try { return localStorage.getItem(key) || ''; } catch (e) { return ''; } }

    const joined = () => texts.filter(Boolean).join(' ').replace(/\s+/g, ' ');

    function release() {
        clearInterval(timer);
        if (stream) stream.getTracks().forEach(track => track.stop());
        if (audio) audio.close().catch(() => {});
        stream = audio = meter = null;
        warn.hidden = true;
        form.classList.remove('is-ending');
    }

    // The check, or the time limit: turn the last piece into text, then put it all in the box
    function done() {
        if (!recorder) return;
        const rec = recorder;
        recorder = null;
        rec.last = true;
        rec.stop();
        release();
        box.classList.add('is-transcribing');
        heard.textContent = joined();
    }

    function finish() {
        Promise.all(pieces).then(() => {
            active = false;
            box.hidden = true;
            form.classList.remove('is-dictating');

            const text = joined();
            if (text) {
                input.value = (input.value.trim() ? input.value.trim() + ' ' : '') + text;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (failed) showNote(t.dictate_failed);
            input.focus();
        });
    }

    box.querySelector('.wr-dictate-done').addEventListener('click', done);

    box.querySelector('.wr-dictate-cancel').addEventListener('click', () => {
        active = false;
        if (recorder) recorder.stop();
        recorder = null;
        release();
        box.hidden = true;
        form.classList.remove('is-dictating');
        input.focus();
    });
})();
