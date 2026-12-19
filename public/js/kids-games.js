var KIDS_PLAYER_KEY = 'ee-kids-player';

function kidsReadPlayer() {
    try {
        var raw = localStorage.getItem(KIDS_PLAYER_KEY);
        return raw ? JSON.parse(raw) : null;
    } catch (error) {
        return null;
    }
}

function kidsWritePlayer(player) {
    localStorage.setItem(KIDS_PLAYER_KEY, JSON.stringify(player));
}

function kidsCsrf() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}

function kidsFormatTime(ms) {
    var tenths = Math.floor((ms || 0) / 100);
    var seconds = Math.floor(tenths / 10);
    var fraction = tenths % 10;
    if (seconds < 60) return seconds + '.' + fraction + 's';
    var minutes = Math.floor(seconds / 60);
    var remain = seconds % 60;
    return minutes + ':' + (remain < 10 ? '0' : '') + remain;
}

function kidsSaveProfile(fields) {
    return fetch('/api/kids/player', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': kidsCsrf()
        },
        body: JSON.stringify(fields)
    }).then(function (response) {
        return response.json().then(function (data) {
            if (!response.ok) {
                var message = (data.errors && Object.values(data.errors)[0] && Object.values(data.errors)[0][0]) || data.message || 'Please check the name, age, and class.';
                throw new Error(message);
            }
            kidsWritePlayer(data);
            return data;
        });
    });
}

function kidsProfileState() {
    return {
        player: null,
        editing: false,
        name: '',
        age: 7,
        className: '',
        error: '',
        saving: false,
        loadProfile: function () {
            this.player = kidsReadPlayer();
            if (!this.player) return;
            this.name = this.player.name;
            this.age = this.player.age;
            this.className = this.player.class_name;
        },
        saveProfile: function () {
            var self = this;
            self.error = '';
            self.saving = true;
            return kidsSaveProfile({
                name: self.name,
                age: Number(self.age),
                class_name: self.className,
                token: self.player ? self.player.token : null
            }).then(function (player) {
                self.player = player;
                self.editing = false;
                self.saving = false;
                return player;
            }).catch(function (error) {
                self.saving = false;
                self.error = error.message || 'Please check the name, age, and class.';
            });
        }
    };
}

function kidsSpeak(text) {
    if (!text || !window.speechSynthesis) return;
    window.speechSynthesis.cancel();
    var utter = new SpeechSynthesisUtterance(text);
    utter.rate = 0.9;
    window.speechSynthesis.speak(utter);
}

function kidsShuffle(list) {
    var copy = list.slice();
    for (var i = copy.length - 1; i > 0; i -= 1) {
        var j = Math.floor(Math.random() * (i + 1));
        var swap = copy[i];
        copy[i] = copy[j];
        copy[j] = swap;
    }
    return copy;
}

document.addEventListener('alpine:init', function () {
    Alpine.data('kidsShelf', function () {
        var state = kidsProfileState();
        state.init = function () { this.loadProfile(); };
        return state;
    });

    Alpine.data('kidsPlay', function (game, band, account) {
        var profile = kidsProfileState();
        profile.band = band || 'growing';
        profile.account = account || null;
        var saveProfile = profile.saveProfile;
        profile.saveProfile = function () {
            var self = this;
            return saveProfile.call(self).then(function (player) {
                if (player && !self.view.ready) self.prepare();
            });
        };
        profile.init = function () {
            var self = this;
            this.loadProfile();
            if (!this.player && this.account && this.account.name) {
                this.name = this.account.name;
                this.age = Number(this.account.age) || 8;
                this.className = 'Family';
                this.saveProfile().finally(function () { self.prepare(); });
            } else if (this.player) {
                this.prepare();
            }
            this.clockTimer = setInterval(function () {
                self.clock = self.formatTime(self.currentElapsed());
            }, 250);
            if (typeof this.$cleanup === 'function') {
                this.$cleanup(function () {
                    self.stopTimers();
                    clearInterval(self.clockTimer);
                });
            }
        };
        return Object.assign(profile, {
            game: game,
            score: 0,
            moves: 0,
            round: 1,
            phase: 'play',
            feedback: null,
            note: '',
            roundLocked: false,
            view: { ready: false },
            lastId: null,
            timer: null,
            noteTimer: null,
            elapsedMs: 0,
            segmentStart: null,
            clock: '0.0s',
            rankText: '',
            boardRows: [],

            prepare: function () {
                this.stopTimers();
                this.score = 0;
                this.moves = 0;
                this.round = 1;
                this.phase = 'play';
                this.feedback = null;
                this.note = '';
                this.roundLocked = false;
                this.lastId = null;
                this.view = { ready: false };
                this.elapsedMs = 0;
                this.segmentStart = Date.now();
                this.rankText = '';
                this.boardRows = [];
                this.deal();
            },

            stopTimers: function () {
                clearTimeout(this.timer);
                clearTimeout(this.noteTimer);
                (this.extraTimers || []).forEach(clearTimeout);
                this.timer = null;
                this.noteTimer = null;
                this.extraTimers = [];
            },

            pick: function (list, avoidId) {
                var pool = list;
                if (avoidId && list.length > 1) {
                    var filtered = list.filter(function (item) { return item.id !== avoidId; });
                    if (filtered.length) pool = filtered;
                }
                return pool[Math.floor(Math.random() * pool.length)];
            },

            deal: function () {
                this.stopTimers();
                var type = this.game.type;
                if (type === 'balloon') this.dealBalloon();
                else if (type === 'popup') this.dealPopup();
                else if (type === 'memory') this.dealMemory();
                else if (type === 'sequence') this.dealSequence();
                else if (type === 'missing') this.dealMissing();
                else if (type === 'odd') this.dealOdd();
                else if (type === 'dots') this.dealDots();
                else if (type === 'shapes') this.dealShapes();
                else if (type === 'join') this.dealJoin();
                else if (type === 'harakat') this.dealHarakat();
                else if (type === 'read') this.dealRead();
                else if (type === 'weight') this.dealWeight();
                else if (type === 'choice') this.dealChoice();
                else if (type === 'race') this.dealRace();
                if (this.band === 'little') {
                    var self = this;
                    setTimeout(function () { kidsSpeak(self.spokenLine()); }, 80);
                }
            },

            spokenLine: function () {
                var view = this.view || {};
                if (view.target && view.target.name) return 'Find ' + view.target.name;
                if (view.prompt) return view.prompt;
                if (view.question && view.question.prompt) return view.question.prompt;
                return (this.game && this.game.title) ? this.game.title : '';
            },

            dealBalloon: function () {
                var letters = this.game.bank.letters;
                var target = this.pick(letters, this.lastId);
                this.lastId = target.id;
                var colors = ['#ef6b5a', '#f2c14e', '#5b8def', '#1f7a4d', '#f08ab0', '#7c6cf0'];
                var balloons = [];
                var i;
                for (i = 0; i < 3; i += 1) balloons.push(this.makeBalloon(target, colors, i));
                var others = letters.filter(function (letter) { return letter.id !== target.id; });
                for (i = 0; i < 4; i += 1) balloons.push(this.makeBalloon(this.pick(others), colors, i + 3));
                balloons = kidsShuffle(balloons).map(function (balloon, index) {
                    balloon.left = 4 + (index * 12);
                    balloon.delay = (index % 4) * 0.25;
                    balloon.duration = 7.2 + (index % 3) * 0.6;
                    return balloon;
                });
                this.view = { ready: true, target: target, balloons: balloons, need: 3, got: 0 };
                var slow = 0;
                balloons.forEach(function (balloon) {
                    slow = Math.max(slow, balloon.duration + balloon.delay);
                });
                var self = this;
                this.timer = setTimeout(function () { self.resolveBalloon(); }, slow * 1000 + 150);
            },

            makeBalloon: function (letter, colors, index) {
                return {
                    key: letter.id + '-' + index + '-' + Math.random().toString(16).slice(2),
                    letterId: letter.id,
                    glyph: letter.glyph,
                    name: letter.name,
                    color: colors[index % colors.length],
                    popped: false
                };
            },

            popBalloon: function (balloon) {
                if (balloon.popped || this.roundLocked || this.phase !== 'play') return;
                balloon.popped = true;
                if (balloon.letterId === this.view.target.id) {
                    this.view.got += 1;
                    if (this.view.got >= this.view.need) {
                        this.finishRound(true, 'You popped every ' + this.view.target.name + '.');
                    }
                } else {
                    this.penalize();
                    this.nudge('That one is ' + balloon.name + '.');
                }
            },

            resolveBalloon: function () {
                if (this.roundLocked || this.phase !== 'play') return;
                if (this.view.got >= this.view.need) return;
                this.penalize();
                this.finishRound(false, 'A ' + this.view.target.name + ' floated away. Pop every ' + this.view.target.glyph + '.');
            },

            dealPopup: function () {
                var letters = this.game.bank.letters;
                var target = this.pick(letters, this.lastId);
                this.lastId = target.id;
                var decoys = kidsShuffle(letters.filter(function (letter) { return letter.id !== target.id; })).slice(0, 2);
                var holes = kidsShuffle([target].concat(decoys));
                this.view = { ready: true, target: target, holes: holes, picked: null, up: false };
                var self = this;
                this.extraTimers = [
                    setTimeout(function () {
                        if (!self.roundLocked && self.view) self.view.up = true;
                    }, 700),
                    setTimeout(function () {
                        if (!self.roundLocked && self.view && self.view.picked == null) self.view.up = false;
                    }, 2900)
                ];
                this.timer = setTimeout(function () {
                    if (!self.roundLocked) {
                        self.penalize();
                        self.finishRound(false, target.name + ' hid. Watch for ' + target.glyph + '.');
                    }
                }, 3600);
            },

            tapHole: function (index) {
                if (this.roundLocked || !this.view.holes || !this.view.up) return;
                var letter = this.view.holes[index];
                if (!letter) return;
                this.view.picked = index;
                if (letter.id === this.view.target.id) {
                    this.finishRound(true, 'That is ' + letter.name + '.');
                } else {
                    this.penalize();
                    this.finishRound(false, 'That is ' + letter.name + '. We wanted ' + this.view.target.name + '.');
                }
            },

            dealMemory: function () {
                var source = this.game.bankName === 'numbers' ? this.game.bank.numbers : this.game.bank.letters;
                var letters = kidsShuffle(source).slice(0, this.game.pairs || 4);
                var cards = [];
                letters.forEach(function (letter) {
                    cards.push({ uid: letter.id + '-glyph', pair: letter.id, label: letter.glyph, big: true, up: false, matched: false });
                    cards.push({ uid: letter.id + '-name', pair: letter.id, label: letter.name, big: false, up: false, matched: false });
                });
                this.view = {
                    ready: true,
                    cards: kidsShuffle(cards),
                    opened: [],
                    busy: false,
                    found: 0,
                    pairs: letters.length,
                    doneLine: this.game.bankName === 'numbers' ? 'You matched every number with its name.' : 'You matched every letter with its name.'
                };
            },

            flipCard: function (card) {
                if (this.roundLocked || this.view.busy || card.up || card.matched) return;
                card.up = true;
                this.moves += 1;
                this.view.opened.push(card);
                if (this.view.opened.length < 2) return;
                var first = this.view.opened[0];
                var second = this.view.opened[1];
                this.view.busy = true;
                var self = this;
                if (first.pair === second.pair) {
                    first.matched = true;
                    second.matched = true;
                    this.view.opened = [];
                    this.view.busy = false;
                    this.view.found += 1;
                    if (this.view.found >= this.view.pairs) {
                        this.score = this.view.found - 1;
                        this.finishRound(true, this.view.doneLine || 'You matched every letter with its name.');
                    }
                    return;
                }
                this.penalize();
                this.timer = setTimeout(function () {
                    first.up = false;
                    second.up = false;
                    self.view.opened = [];
                    self.view.busy = false;
                }, 750);
            },

            dealSequence: function () {
                var sequence;
                if (this.game.style === 'train') {
                    var size = 7;
                    var start = (this.round - 1) * size;
                    sequence = this.game.bank.letters.slice(start, start + size);
                } else {
                    sequence = this.game.bank.sequences[this.round - 1];
                }
                this.view = {
                    ready: true,
                    order: sequence,
                    choices: kidsShuffle(sequence),
                    step: 0,
                    placed: [],
                    errors: 0,
                    shake: null
                };
            },

            tapSequence: function (item) {
                if (this.roundLocked || this.used(item.id)) return;
                var expect = this.view.order[this.view.step];
                if (item.id !== expect.id) {
                    this.view.errors += 1;
                    this.penalize();
                    this.view.shake = item.id;
                    this.nudge('Not yet. ' + expect.name + ' comes next.');
                    var self = this;
                    this.noteTimer = setTimeout(function () { self.view.shake = null; }, 350);
                    return;
                }
                this.view.placed.push(item);
                this.view.step += 1;
                this.note = '';
                if (this.view.step >= this.view.order.length) {
                    var clean = this.view.errors === 0;
                    var names = this.view.order.map(function (step) { return step.name; }).join(', ');
                    this.finishRound(clean, clean ? 'In order: ' + names + '.' : 'You found the order. One tap was early, so this round is not clear.');
                }
            },

            used: function (id) {
                if (!this.view.placed) return false;
                return this.view.placed.some(function (item) { return item.id === id; });
            },

            dealMissing: function () {
                var letters = this.game.bank.letters;
                var start = Math.floor(Math.random() * (letters.length - 3));
                var window = letters.slice(start, start + 4);
                var hideAt = Math.floor(Math.random() * window.length);
                var hidden = window[hideAt];
                var decoys = kidsShuffle(letters.filter(function (letter) {
                    return !window.some(function (item) { return item.id === letter.id; });
                })).slice(0, 2);
                this.view = {
                    ready: true,
                    row: window.map(function (letter, index) { return index === hideAt ? null : letter; }),
                    choices: this.asChoices([hidden].concat(decoys), hidden.id, true),
                    praise: hidden.name + ' belongs in that space.',
                    why: 'The missing letter is ' + hidden.name + ' (' + hidden.glyph + ').',
                    picked: null
                };
            },

            dealOdd: function () {
                if (this.game.bankName === 'families') {
                    this.dealFamily();
                    return;
                }
                var letters = this.game.bank.letters;
                var same = this.pick(letters);
                var other = this.pick(letters.filter(function (letter) { return letter.id !== same.id; }));
                var cells = [same, same, same, other].map(function (letter, index) {
                    return {
                        id: 'cell-' + index,
                        label: letter.glyph,
                        hint: '',
                        big: true,
                        correct: index === 3
                    };
                });
                this.view = {
                    ready: true,
                    choices: kidsShuffle(cells),
                    praise: other.name + ' is the different letter.',
                    why: 'Three are ' + same.name + '. ' + other.name + ' is the odd one.',
                    picked: null
                };
            },

            dealFamily: function () {
                var families = this.game.bank.families;
                var family = families[Math.floor(Math.random() * families.length)];
                var letters = this.game.bank.letters;
                var members = family.ids.map(function (id) {
                    return letters.filter(function (letter) { return letter.id === id; })[0];
                });
                var outsider = this.pick(letters.filter(function (letter) {
                    return family.ids.indexOf(letter.id) === -1;
                }));
                var cells = members.concat([outsider]).map(function (letter, index) {
                    return {
                        id: 'cell-' + index,
                        label: letter.glyph,
                        hint: letter.name,
                        big: true,
                        correct: letter.id === outsider.id
                    };
                });
                var names = this.nameList(members.map(function (letter) { return letter.name; }));
                this.view = {
                    ready: true,
                    prompt: 'Which letter does not belong?',
                    choices: kidsShuffle(cells),
                    praise: outsider.name + ' does not belong. ' + names + ' belong together.',
                    why: names + ' look alike. ' + outsider.name + ' is from another family.',
                    picked: null
                };
            },

            nameList: function (names) {
                if (names.length < 2) return names[0] || '';
                if (names.length === 2) return names[0] + ' and ' + names[1];
                return names.slice(0, -1).join(', ') + ', and ' + names[names.length - 1];
            },

            dealDots: function () {
                var letters = this.game.bank.letters;
                var ask = [0, 1, 2, 3][Math.floor(Math.random() * 4)];
                var pool = letters.filter(function (letter) { return letter.dots === ask; });
                var answer = this.pick(pool, this.lastId);
                this.lastId = answer.id;
                var decoys = kidsShuffle(letters.filter(function (letter) { return letter.dots !== ask; })).slice(0, 2);
                var dotWord = ask === 1 ? '1 dot' : ask + ' dots';
                this.view = {
                    ready: true,
                    prompt: 'Find the letter with ' + dotWord + '.',
                    choices: this.asChoices([answer].concat(decoys), answer.id, true),
                    praise: answer.name + ' has ' + dotWord + '.',
                    why: 'Look at the dots. ' + answer.name + ' (' + answer.glyph + ') has ' + dotWord + '.',
                    picked: null
                };
            },

            dealShapes: function () {
                var pool = this.game.bank.letters.filter(function (letter) { return letter.joins; });
                var answer = this.pick(pool, this.lastId);
                this.lastId = answer.id;
                var decoys = kidsShuffle(pool.filter(function (letter) { return letter.id !== answer.id; })).slice(0, 2);
                var shapeChoices = this.asChoices([answer].concat(decoys), answer.id, false);
                shapeChoices.forEach(function (choice) { choice.hint = ''; });
                this.view = {
                    ready: true,
                    prompt: 'Which letter is this at the start of a word?',
                    hero: answer.glyph + '\u0640',
                    choices: shapeChoices,
                    praise: 'This is ' + answer.name + ' when it joins.',
                    why: answer.name + ' (' + answer.glyph + ') changes shape when a letter follows it.',
                    picked: null
                };
            },

            dealJoin: function () {
                var rows = this.game.bank.joins;
                var row = rows[Math.floor(Math.random() * rows.length)];
                var choices = [{ id: 'joined', label: row.joined, big: true, correct: true }].concat(row.decoys.map(function (word, index) {
                    return { id: 'decoy-' + index, label: word, big: true, correct: false };
                }));
                this.view = {
                    ready: true,
                    hold: true,
                    shown: 1,
                    parts: row.parts,
                    choices: kidsShuffle(choices),
                    praise: row.parts.join(' then ') + ' is written ' + row.joined + '.',
                    why: 'Together, those letters are written ' + row.joined + '.',
                    picked: null
                };
                var self = this;
                this.timer = setTimeout(function () { self.revealNext(); }, 700);
            },

            revealNext: function () {
                if (this.phase !== 'play' || this.roundLocked || !this.view.parts) return;
                if (this.view.shown >= this.view.parts.length) {
                    this.view.hold = false;
                    return;
                }
                this.view.shown += 1;
                var self = this;
                this.timer = setTimeout(function () { self.revealNext(); }, 700);
            },

            dealHarakat: function () {
                if (this.game.bankName === 'tanween') {
                    this.dealTanween();
                    return;
                }
                var marks = this.game.bank.marks;
                var bases = this.game.bank.letters.filter(function (letter) {
                    return ['ba', 'ta', 'meem', 'lam', 'noon', 'seen'].indexOf(letter.id) !== -1;
                });
                var base = this.pick(bases);
                var mark = this.pick(marks, this.lastId);
                this.lastId = mark.id;
                var options = kidsShuffle(marks).slice(0, 4);
                if (!options.some(function (item) { return item.id === mark.id; })) {
                    options[0] = mark;
                    options = kidsShuffle(options);
                }
                this.view = {
                    ready: true,
                    prompt: 'What is this mark called?',
                    hero: base.glyph + mark.mark,
                    choices: options.map(function (item) {
                        return { id: item.id, label: item.name, big: false, correct: item.id === mark.id };
                    }),
                    praise: 'That mark is ' + mark.name + '. It sits ' + mark.place + '.',
                    why: 'The mark ' + mark.place + ' is called ' + mark.name + '.',
                    picked: null
                };
            },

            dealTanween: function () {
                var marks = this.game.bank.tanween;
                var bases = this.game.bank.letters.filter(function (letter) {
                    return ['ba', 'ta', 'meem', 'lam', 'noon', 'seen'].indexOf(letter.id) !== -1;
                });
                var base = this.pick(bases);
                var mark = this.pick(marks, this.lastId);
                this.lastId = mark.id;
                this.view = {
                    ready: true,
                    prompt: 'An, in, or un?',
                    hero: base.glyph + mark.mark,
                    choices: kidsShuffle(marks.map(function (item) {
                        return { id: item.id, label: item.name, big: false, correct: item.id === mark.id };
                    })),
                    praise: mark.why,
                    why: mark.why,
                    picked: null
                };
            },

            dealRead: function () {
                var marks = {};
                this.game.bank.marks.forEach(function (mark) { marks[mark.id] = mark; });
                var vowels = [
                    { id: 'a', sound: 'a', markId: 'zabar' },
                    { id: 'i', sound: 'i', markId: 'zer' },
                    { id: 'u', sound: 'u', markId: 'pesh' }
                ];
                var base = this.pick(this.game.bank.sounds, this.lastId);
                this.lastId = base.glyph;
                var vowel = vowels[Math.floor(Math.random() * vowels.length)];
                var spoken = base.sound + vowel.sound;
                this.view = {
                    ready: true,
                    prompt: 'Which one says ' + spoken + '?',
                    sound: spoken,
                    choices: kidsShuffle(vowels.map(function (item) {
                        return {
                            id: item.id,
                            label: base.glyph + marks[item.markId].mark,
                            big: true,
                            correct: item.id === vowel.id
                        };
                    })),
                    praise: spoken + ' is ' + base.name + ' with ' + marks[vowel.markId].name + '.',
                    why: spoken + ' needs ' + marks[vowel.markId].name + ', the mark ' + marks[vowel.markId].place + '.',
                    picked: null
                };
            },

            dealWeight: function () {
                if (this.game.bankName === 'madd') {
                    this.dealMadd();
                    return;
                }
                if (this.game.bankName === 'qalqalah') {
                    this.dealBounce();
                    return;
                }
                var pool = this.game.bank.letters.filter(function (letter) { return letter.heavy === true || letter.heavy === false; });
                var letter = this.pick(pool, this.lastId);
                this.lastId = letter.id;
                var kind = letter.heavy ? 'full mouth' : 'thin sound';
                this.view = {
                    ready: true,
                    prompt: 'Full mouth, or a thin sound?',
                    hero: letter.glyph,
                    heroNote: letter.name,
                    choices: kidsShuffle([
                        { id: 'heavy', label: 'Full mouth', big: false, correct: letter.heavy === true },
                        { id: 'light', label: 'Thin sound', big: false, correct: letter.heavy === false }
                    ]),
                    praise: letter.name + ' is read with a ' + kind + '.',
                    why: letter.name + ' (' + letter.glyph + ') is read with a ' + kind + '. The full-mouth letters are Kha, Sad, Dad, Taw, Zaw, Ghain, and Qaf.',
                    picked: null
                };
            },

            dealMadd: function () {
                var row = this.pick(this.game.bank.madd, this.lastId);
                this.lastId = row.id;
                this.view = {
                    ready: true,
                    prompt: 'Short, or long?',
                    hero: row.glyph,
                    heroNote: row.name,
                    choices: kidsShuffle([
                        { id: 'short', label: 'Short', big: false, correct: row.long === false },
                        { id: 'long', label: 'Long', big: false, correct: row.long === true }
                    ]),
                    praise: row.why,
                    why: row.why,
                    picked: null
                };
            },

            dealBounce: function () {
                var row = this.pick(this.game.bank.qalqalah, this.lastId);
                this.lastId = row.id;
                this.view = {
                    ready: true,
                    prompt: 'Does this letter bounce?',
                    hero: row.glyph,
                    heroNote: row.name,
                    choices: kidsShuffle([
                        { id: 'bounce', label: 'It bounces', big: false, correct: row.bounce === true },
                        { id: 'quiet', label: 'It stays quiet', big: false, correct: row.bounce === false }
                    ]),
                    praise: row.why,
                    why: row.why,
                    picked: null
                };
            },

            dealChoice: function () {
                if (!this.queue || this.round === 1) {
                    this.queue = kidsShuffle(this.game.bank.items).slice(0, this.game.rounds);
                }
                var item = this.queue[this.round - 1];
                var decoys = kidsShuffle(this.game.bank.items.filter(function (other) { return other.id !== item.id; })).slice(0, 2);
                this.view = {
                    ready: true,
                    prompt: item.prompt,
                    choices: kidsShuffle([item].concat(decoys)).map(function (choice) {
                        if (choice.name) {
                            return {
                                id: choice.id,
                                label: choice.name,
                                hint: choice.honorific,
                                hintRtl: false,
                                big: false,
                                correct: choice.id === item.id
                            };
                        }
                        return {
                            id: choice.id,
                            label: choice.english,
                            hint: choice.arabic,
                            hintRtl: true,
                            big: false,
                            correct: choice.id === item.id
                        };
                    }),
                    praise: item.why,
                    why: item.why,
                    picked: null
                };
            },

            dealRace: function () {
                if (!this.queue || this.round === 1) {
                    this.queue = kidsShuffle(this.game.bank.items).slice(0, this.game.rounds);
                }
                var item = this.queue[this.round - 1];
                this.view = { ready: true, question: item, picked: null };
            },

            answerRace: function (value) {
                if (this.roundLocked || !this.view.question) return;
                this.view.picked = value;
                var ok = value === this.view.question.answer;
                if (!ok) this.penalize();
                this.finishRound(ok, this.view.question.why);
            },

            asChoices: function (letters, answerId, big) {
                return kidsShuffle(letters.map(function (letter) {
                    return {
                        id: letter.id,
                        label: big ? letter.glyph : letter.name,
                        hint: big ? letter.name : letter.glyph,
                        big: big,
                        correct: letter.id === answerId
                    };
                }));
            },

            choose: function (choice) {
                if (this.roundLocked || this.view.hold || !choice) return;
                this.view.picked = choice.id;
                if (!choice.correct) this.penalize();
                this.finishRound(!!choice.correct, choice.correct ? this.view.praise : this.view.why);
            },

            choiceClass: function (choice) {
                if (this.feedback && choice.correct) return 'border-[#10B981] bg-[#084B38]';
                if (this.feedback && choice.id === this.view.picked) return 'border-[#FBBF24] bg-[#78350F]';
                if (this.feedback) return 'bg-[#0C271F] border-[#153F32] opacity-50';
                return 'bg-[#0C271F] border-[#153F32]';
            },

            penalize: function () {
                if (this.band === 'little') return;
                this.elapsedMs += 5000;
                this.clock = this.formatTime(this.currentElapsed());
            },

            nudge: function (text) {
                this.note = text;
                clearTimeout(this.noteTimer);
                var self = this;
                this.noteTimer = setTimeout(function () { self.note = ''; }, 900);
            },

            finishRound: function (ok, text) {
                if (this.roundLocked) return;
                this.roundLocked = true;
                this.freezeTime();
                this.stopTimers();
                if (ok) this.score += 1;
                this.feedback = { ok: !!ok, text: text };
                var self = this;
                this.timer = setTimeout(function () { self.continueRound(); }, 1500);
            },

            continueRound: function () {
                if (this.phase !== 'play' || !this.feedback) return;
                this.stopTimers();
                var finished = this.round;
                this.feedback = null;
                this.note = '';
                this.roundLocked = false;
                if (finished >= this.game.rounds) {
                    this.phase = 'done';
                    this.clock = this.formatTime(this.elapsedMs);
                    this.submitScore();
                    return;
                }
                this.round += 1;
                this.segmentStart = Date.now();
                this.deal();
            },

            currentElapsed: function () {
                if (!this.segmentStart) return this.elapsedMs;
                return this.elapsedMs + (Date.now() - this.segmentStart);
            },

            freezeTime: function () {
                if (!this.segmentStart) return;
                this.elapsedMs += Date.now() - this.segmentStart;
                this.segmentStart = null;
                this.clock = this.formatTime(this.elapsedMs);
            },

            formatTime: function (ms) {
                return kidsFormatTime(ms);
            },

            submitScore: function () {
                if (!this.player) return;
                var self = this;
                self.boardRows = [];
                fetch('/api/kids/score', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': kidsCsrf()
                    },
                    body: JSON.stringify({
                        token: self.player.token,
                        game: self.game.slug,
                        time_ms: Math.max(1000, self.elapsedMs),
                        stars: self.stars(),
                        score: self.score
                    })
                }).then(function (response) {
                    return response.json();
                }).then(function (data) {
                    if (!data.saved) {
                        self.rankText = 'Your time is on this picture.';
                        return;
                    }
                    self.rankText = data.best
                        ? 'Best time. You are number ' + data.rank + ' on the leaderboard.'
                        : 'Your best time is number ' + data.rank + ' on the leaderboard.';
                    if (data.best) self.loadBoard();
                }).catch(function () {
                    self.rankText = 'The time is on this picture. The leaderboard could not be reached.';
                });
            },

            loadBoard: function () {
                var self = this;
                fetch('/api/kids/leaderboard?game=' + encodeURIComponent(self.game.slug), {
                    headers: { 'Accept': 'application/json' }
                }).then(function (response) {
                    return response.json();
                }).then(function (data) {
                    self.boardRows = data.rows || [];
                }).catch(function () {
                    self.boardRows = [];
                });
            },

            paintCard: function () {
                var canvas = this.$refs.card;
                if (!canvas) return null;
                var ctx = canvas.getContext('2d');
                ctx.fillStyle = '#051B14';
                ctx.fillRect(0, 0, 1080, 1350);
                ctx.fillStyle = '#0C271F';
                ctx.beginPath();
                if (ctx.roundRect) ctx.roundRect(70, 80, 940, 1190, 48);
                else ctx.rect(70, 80, 940, 1190);
                ctx.fill();
                ctx.fillStyle = '#10B981';
                ctx.font = '700 36px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('THE ETERNAL ECHO', 540, 180);
                ctx.fillStyle = '#FBBF24';
                ctx.font = '700 92px sans-serif';
                ctx.fillText(this.stars() >= 1 ? '★'.repeat(this.stars()) : '★', 540, 320);
                ctx.fillStyle = '#E6F5EE';
                ctx.font = '800 72px sans-serif';
                ctx.fillText(this.player ? this.player.name : 'Kids game', 540, 460);
                ctx.fillStyle = '#A3C7B9';
                ctx.font = '700 36px sans-serif';
                ctx.fillText(this.player ? ('Age ' + this.player.age + '  ·  ' + this.player.class_label) : '', 540, 530);
                ctx.fillStyle = '#E6F5EE';
                ctx.font = '800 54px sans-serif';
                ctx.fillText(this.game.title || 'Kids game', 540, 680);
                ctx.fillStyle = '#10B981';
                ctx.font = '800 120px sans-serif';
                ctx.fillText(this.formatTime(this.elapsedMs), 540, 860);
                ctx.fillStyle = '#A3C7B9';
                ctx.font = '700 40px sans-serif';
                ctx.fillText(this.summary(), 540, 960);
                ctx.fillStyle = '#FBBF24';
                ctx.font = '700 32px sans-serif';
                ctx.fillText(this.rankText || 'Kids games', 540, 1080);
                ctx.fillStyle = '#245D4B';
                ctx.fillRect(180, 1160, 720, 2);
                ctx.fillStyle = '#A3C7B9';
                ctx.font = '700 28px sans-serif';
                ctx.fillText('theeternalecho.asloobulhayat.com', 540, 1220);
                return canvas;
            },

            downloadCard: function () {
                var canvas = this.paintCard();
                if (!canvas) return;
                var link = document.createElement('a');
                link.download = (this.game.slug || 'kids-game') + '.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
            },

            shareCard: function () {
                var self = this;
                var canvas = this.paintCard();
                if (!canvas) return;
                var text = (this.player ? this.player.name + ' finished ' : 'Finished ') + (this.game.title || 'a kids game') + ' in ' + this.formatTime(this.elapsedMs) + '.';
                canvas.toBlob(function (blob) {
                    var file = new File([blob], (self.game.slug || 'kids-game') + '.png', { type: 'image/png' });
                    if (navigator.canShare && navigator.canShare({ files: [file] })) {
                        navigator.share({ files: [file], title: 'Kids game', text: text }).catch(function () {});
                        return;
                    }
                    self.downloadCard();
                }, 'image/png');
            },

            stars: function () {
                return 3;
            },

            summary: function () {
                if (this.game.type === 'memory') {
                    var pairs = (this.view && this.view.pairs) || 4;
                    return pairs + ' pairs in ' + this.moves + ' turns';
                }
                return this.score + ' of ' + this.game.rounds + ' clear';
            },

            carLeft: function () {
                if (!this.game.rounds) return 0;
                return Math.min(88, (this.score / this.game.rounds) * 88);
            }
        });
    });
});
