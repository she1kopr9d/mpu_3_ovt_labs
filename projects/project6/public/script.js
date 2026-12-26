'use strict';

function pow(x, n) {
    let result = 1;

    for (let i = 0; i < n; i++) {
        result *= x;
    }

    return result;
}

function gcd(a, b) {
    while (b !== 0) {
        const remainder = a % b;
        a = b;
        b = remainder;
    }

    return a;
}

function minDigit(x) {
    let value = Math.abs(x);
    if (value === 0) {
        return 0;
    }

    let minimum = 9;
    while (value > 0) {
        minimum = value % 10 < minimum ? value % 10 : minimum;
        value = Math.floor(value / 10);
    }

    return minimum;
}

function pluralizeRecords(n) {
    const lastTwoDigits = n % 100;
    const lastDigit = n % 10;
    let verb = 'было найдено';
    let noun = 'записей';

    if (lastTwoDigits < 11 || lastTwoDigits > 14) {
        if (lastDigit === 1) {
            verb = 'была найдена';
            noun = 'запись';
        } else if (lastDigit >= 2 && lastDigit <= 4) {
            noun = 'записи';
        }
    }

    return `В результате выполнения запроса ${verb} ${n} ${noun}`;
}

function fibb(n) {
    let current = 0n;
    let next = 1n;

    for (let i = 0; i < n; i++) {
        const sum = current + next;
        current = next;
        next = sum;
    }

    return current.toString();
}

const examples = [
    `pow(-2, 3) = ${pow(-2, 3)}`,
    `gcd(48, 18) = ${gcd(48, 18)}`,
    `minDigit(583) = ${minDigit(583)}`,
    pluralizeRecords(22),
    `F(1000) содержит ${fibb(1000).length} цифр`,
];

const tasks = [
    {
        name: 'pow(x, n)',
        fields: [['x', 'Число'], ['n', 'Степень']],
        run({ x, n }) {
            if (!Number.isFinite(x) || !Number.isInteger(n) || n < 1) {
                throw new Error('Введите число и натуральную степень.');
            }
            return pow(x, n);
        },
    },
    {
        name: 'gcd(a, b)',
        fields: [['a', 'Первое число'], ['b', 'Второе число']],
        run({ a, b }) {
            if (!Number.isInteger(a) || !Number.isInteger(b) || a < 0 || b < 0) {
                throw new Error('Нужны неотрицательные целые числа.');
            }
            if (a === 0 && b === 0) {
                throw new Error('НОД(0, 0) не определён.');
            }
            return gcd(a, b);
        },
    },
    {
        name: 'minDigit(x)',
        fields: [['x', 'Целое число']],
        run({ x }) {
            if (!Number.isSafeInteger(x)) {
                throw new Error('Введите целое число.');
            }
            return minDigit(x);
        },
    },
    {
        name: 'pluralizeRecords(n)',
        fields: [['n', 'Количество записей']],
        run({ n }) {
            if (!Number.isSafeInteger(n) || n < 0) {
                throw new Error('Введите неотрицательное целое число.');
            }
            return pluralizeRecords(n);
        },
    },
    {
        name: 'fibb(n)',
        fields: [['n', 'Индекс 0–1000']],
        run({ n }) {
            if (!Number.isInteger(n) || n < 0 || n > 1000) {
                throw new Error('Индекс должен быть целым числом от 0 до 1000.');
            }
            return fibb(n);
        },
    },
];

function createTaskForm(task) {
    const form = document.createElement('form');
    form.className = 'task';

    const fields = task.fields.map(([name, label]) => `
        <label>
            ${label}
            <input name="${name}" type="number" step="any" required>
        </label>
    `).join('');

    form.innerHTML = `
        <strong>${task.name}</strong>
        ${fields}
        <button type="submit">Вычислить</button>
        <output class="answer" aria-live="polite"></output>
    `;

    const output = form.querySelector('output');

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        try {
            const values = {};
            for (const [name] of task.fields) {
                const input = form.elements.namedItem(name);
                if (input.value === '') {
                    throw new Error('Заполните все поля.');
                }
                values[name] = Number(input.value);
            }

            output.textContent = String(task.run(values));
            output.classList.remove('error');
        } catch (error) {
            output.textContent = error.message;
            output.classList.add('error');
        }
    });

    return form;
}

const examplesList = document.querySelector('#examples');
for (const example of examples) {
    const item = document.createElement('li');
    item.textContent = example;
    examplesList.append(item);
}

const forms = document.querySelector('#forms');
for (const task of tasks) {
    forms.append(createTaskForm(task));
}
