function renderCastPreview(form) {
    const panel = form?.querySelector('[data-cast-preview]');
    if (!panel) return;
    const spell = JSON.parse(panel.dataset.spell);
    const selected = form.querySelector('[data-resource][aria-pressed="true"]');
    const engine = { castLevel: selected ? Number(selected.dataset.level) : spell.level, characterContext: {level: Number(panel.dataset.characterLevel)},
        castPlainText(value) {
            return String(value ?? '')
                .replace(/<[^>]*>/g, ' ')
                .replace(/\{@[^ ]+\s+([^}|]+)[^}]*\}/g, '$1')
                .replace(/\*\*|__/g, '')
                .replace(/\s+/g, ' ')
                .trim();
        },

        castDiceGroups(text) {
            const groups = [];
            const rx = /\b\d+d\d+(?:\s*[+\-]\s*\d+)?\b/ig;
            const clean = this.castPlainText(text);
            for (const match of clean.matchAll(rx)) {
                const value = match[0].replace(/\s*([+\-])\s*/g, ' $1 ').trim();
                if (!groups.includes(value)) groups.push(value);
            }
            return groups;
        },

        castDiceParts(expression) {
            const match = String(expression ?? '').match(/^(\d+)d(\d+)(?:\s*([+\-])\s*(\d+))?$/i);
            if (!match) return null;
            return {
                count: Number(match[1]),
                faces: Number(match[2]),
                mod: match[4] ? (match[3] === '-' ? -Number(match[4]) : Number(match[4])) : 0,
            };
        },

        castDiceText(parts) {
            if (!parts) return '';
            return `${parts.count}d${parts.faces}`
                + (parts.mod > 0 ? ` + ${parts.mod}` : parts.mod < 0 ? ` - ${Math.abs(parts.mod)}` : '');
        },

        castUpcastPreview(spell) {
            const initial = Number(spell?.level ?? 0);
            const selected = Number(this.castLevel ?? initial);
            const text = this.castPlainText(spell?.higher_level_text ?? '');
            if (!spell || initial === 0 || selected <= initial || !text) {
                return { active: false, shortText: '', description: '', increment: null };
            }

            const incrementMatch = text.match(
                /(?:damage|dano)[^.]{0,95}?(?:increas(?:es|ed?)\s+by|aumenta\s+em)\s+(\d+d\d+(?:\s*[+\-]\s*\d+)?)[^.]{0,90}?(?:each|every|per|cada)\s+(?:spell\s+slot\s+)?(?:slot\s+)?(?:level|nível|circulo|círculo)/iu
            );
            const increment = incrementMatch ? this.castDiceParts(incrementMatch[1]) : null;
            const shortText = increment
                ? `+${this.castDiceText(increment)} / círculo acima`
                : text.length > 94 ? text.slice(0, 91).trimEnd() + '…' : text;
            return { active: true, shortText, description: text, increment };
        },


        castDamageTypeLabels(spell) {
            const names = {
                acid: 'Ácido', cold: 'Frio', fire: 'Fogo', force: 'Energia',
                lightning: 'Elétrico', necrotic: 'Necrótico', poison: 'Veneno',
                psychic: 'Psíquico', radiant: 'Radiante', thunder: 'Trovejante',
                bludgeoning: 'Concussão', piercing: 'Perfurante', slashing: 'Cortante',
            };
            const data = spell?.damage_types;
            const input = Array.isArray(data) ? data :
                typeof data === 'string' ? (() => {
                    try { const parsed = JSON.parse(data); return Array.isArray(parsed) ? parsed : [data]; }
                    catch (_) { return [data]; }
                })() : [];
            return [...new Set(input.map(type => names[String(type).toLowerCase().trim()] ??
                (Object.values(names).includes(type) ? type : '')).filter(Boolean))];
        },

        castDamageTypeFromContext(before, after) {
            const types = {
                'acid': 'Ácido', 'ácido': 'Ácido', 'cold': 'Frio', 'frio': 'Frio',
                'fire': 'Fogo', 'fogo': 'Fogo', 'force': 'Energia', 'energia': 'Energia',
                'lightning': 'Elétrico', 'elétrico': 'Elétrico', 'electric': 'Elétrico',
                'necrotic': 'Necrótico', 'necrótico': 'Necrótico',
                'poison': 'Veneno', 'veneno': 'Veneno',
                'psychic': 'Psíquico', 'psíquico': 'Psíquico',
                'radiant': 'Radiante', 'radiante': 'Radiante',
                'thunder': 'Trovejante', 'trovejante': 'Trovejante',
                'bludgeoning': 'Concussão', 'concussão': 'Concussão',
                'piercing': 'Perfurante', 'perfurante': 'Perfurante',
                'slashing': 'Cortante', 'cortante': 'Cortante',
            };
            const pattern = new RegExp('\\b(' + Object.keys(types).filter(x => !/[^a-z]/.test(x)).join('|') + ')\\b', 'gi');

            const next = (after.slice(0, 54).match(pattern) ?? [])[0];
            if (next) return types[next.toLowerCase()] ?? '';
            const previous = [...before.slice(-38).matchAll(pattern)].pop()?.[0];
            if (previous) return types[previous.toLowerCase()] ?? '';

            const accented = /(?:ácido|elétrico|necrótico|psíquico|concussão)/iu;
            const later = after.slice(0,54).match(accented)?.[0];
            const earlier = before.slice(-38).match(accented)?.[0];
            return types[(later || earlier || '').toLowerCase()] ?? '';
        },

        castDamageCondition(before) {
            const sentence = String(before).split(/(?<=[.!?])\s+/u).pop() || '';
            const value = sentence.toLowerCase();
            if (/(?:missing any of its hit points|lost (?:any|some) hit points|below (?:its )?(?:hit point )?maximum|already (?:damaged|wounded)|faltar? (?:algum|pontos?)|perdeu pontos? de vida|estiver ferid)/iu.test(value)) {
                return 'Alvo ferido';
            }
            if (/(?:if|when|se|quando)[^.!?]{0,100}(?:move|moves|moving|mover|moviment)/iu.test(value)) {
                return 'Se o alvo se mover';
            }
            if (/(?:another creature|second creature|other creature|outra criatura|segundo alvo)/iu.test(value)) {
                return 'Outro alvo';
            }
            if (/(?:if|when|se|quando)[^.!?]{0,95}(?:enter(?:s|ed)?|start(?:s)? (?:its|their) turn|entrar|começar o turno)/iu.test(value)) {
                return 'Ao entrar ou iniciar turno';
            }
            return '';
        },

        castScaleCantripDamage(expression, spell) {
            if (Number(spell?.level ?? 0) !== 0) return expression;
            const original = this.castDiceParts(expression);
            if (!original) return expression;
            const rows = Array.isArray(spell?.scaling_level_dice) ? spell.scaling_level_dice : [];
            const level = Number(this.characterContext?.level ?? 1);
            const progressions = [];
            for (const row of rows) {
                const levels = Array.isArray(row?.levels) ? row.levels : [];
                const baseline = [...levels].sort((a,b) => Number(a.level ?? 0) - Number(b.level ?? 0))[0];
                const active = [...levels].filter(l => Number(l.level ?? 0) <= level)
                    .sort((a,b) => Number(b.level ?? 0) - Number(a.level ?? 0))[0];
                const start = this.castDiceParts(this.castDiceGroups(baseline?.value ?? '')[0]);
                const now = this.castDiceParts(this.castDiceGroups(active?.value ?? '')[0]);
                if (start && now && start.faces === now.faces) progressions.push({start,now});
            }


            const match = progressions.find(p => p.start.faces === original.faces && p.start.count === original.count)
                ?? (progressions.length === 1 && progressions[0].start.count === original.count ? progressions[0] : null);
            if (match) {
                return this.castDiceText({...original, count: original.count + match.now.count - match.start.count});
            }


            const upgrade = this.castPlainText([spell?.description,spell?.higher_level_text].filter(Boolean).join(' '));
            const explicit = upgrade.match(/(?:damage increases by|dano aumenta em)\s+(?:one die|um dado|(1d\d+))[^.]{0,160}(?:5th|5º)[^.]{0,100}(?:11th|11º)[^.]{0,100}(?:17th|17º)/iu);
            if (explicit && (!explicit[1] || this.castDiceParts(explicit[1])?.faces === original.faces)) {
                const steps = level >= 17 ? 3 : level >= 11 ? 2 : level >= 5 ? 1 : 0;
                return this.castDiceText({...original, count: original.count + steps});
            }
            return expression;
        },

        castDamageOptions(spell) {
            if (!spell) return [];
            const plain = this.castPlainText(spell.description ?? '');
            const damageWord = /(?:damage|dano|damages|danos)/iu;
            if (!damageWord.test(plain)) return [];
            const typeList = this.castDamageTypeLabels(spell);



            const cut = plain.search(/(?:cantrip upgrade|at higher levels|aprimoramento do truque|em níveis superiores|(?:the spell.s )?damage increases by (?:one die|1d\d+) when|dano aumenta em (?:um dado|1d\d+) quando)/iu);
            const source = cut >= 0 ? plain.slice(0, cut) : plain;
            const matches = [...source.matchAll(/\b\d+d\d+(?:\s*[+\-]\s*\d+)?\b/gi)];
            const options = [];
            for (const match of matches) {
                const start = match.index;
                const end = start + match[0].length;
                const before = source.slice(Math.max(0, start-125), start);
                const after = source.slice(end, Math.min(source.length, end+72));
                const type = this.castDamageTypeFromContext(before,after);
                const nearby = (before.slice(-40) + ' ' + after.slice(0,65));
                if (!type && !damageWord.test(nearby)) continue;
                const condition = this.castDamageCondition(before);
                const dice = Number(spell.level ?? 0) === 0
                    ? this.castScaleCantripDamage(match[0].replace(/\s*([+\-])\s*/g,' $1 '),spell)
                    : match[0].replace(/\s*([+\-])\s*/g,' $1 ');
                const qualifier = /\b(?:each|every)\s+(?:dart|missile)\b|\b(?:cada)\s+(?:dardo|projétil)/iu.test(before+' '+after)
                    ? 'Por projétil' : '';
                const outputType = type || (typeList.length === 1 ? typeList[0] : typeList.join(' / '));
                const item = { dice, type:outputType, condition, qualifier };
                if (!options.some(row => row.dice === dice && row.type === outputType && row.condition === condition && row.qualifier === qualifier)) {
                    options.push(item);
                }
                if (options.length >= 5) break;
            }


            if (options.length === 2 && options[1].condition === 'Alvo ferido' && !options[0].condition) {
                options[0].condition = 'Alvo com PV completos';
            }


            if (options.length === 1 && Number(spell.level ?? 0) > 0) {
                const upcast = this.castUpcastPreview(spell);
                const initial = Number(spell.level ?? 0);
                const base = this.castDiceParts(options[0].dice);
                if (upcast.active && upcast.increment && base && base.faces === upcast.increment.faces && !options[0].qualifier) {
                    const steps = Math.max(0,Number(this.castLevel)-initial);
                    options[0].dice = this.castDiceText({count:base.count+steps*upcast.increment.count,faces:base.faces,mod:base.mod+steps*upcast.increment.mod});
                }
            }
            return options;
        },

    };
    const hits = engine.castDamageOptions(spell);
    const list = panel.querySelector('[data-damage-options]');
    list.replaceChildren();
    for (const hit of hits) {
        const line = document.createElement('p');
        const dice = document.createElement('strong');
        dice.textContent = hit.dice;
        line.append(dice, document.createTextNode(' ' + [hit.type, hit.condition, hit.qualifier].filter(Boolean).join(' · ')));
        list.append(line);
    }
    panel.hidden = !hits.length;
}
