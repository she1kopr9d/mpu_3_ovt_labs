function priority(operation) {
    if (operation === 'u-') {
        return 3;
    }
    return operation === '+' || operation === '-' ? 1 : 2;
}

function isNumeric(str) {
    return /^(?:\d+(?:\.\d*)?|\.\d+)$/.test(str);
}

function isDigit(str) {
    return /^\d$/.test(str);
}

function isOperation(str) {
    return /^[+*/-]$/.test(str);
}

function tokenize(str) {
    const tokens = [];
    let lastNumber = '';
    for (const char of str) {
        if (isDigit(char) || char === '.') {
            lastNumber += char;
        } else {
            if (lastNumber.length > 0) {
                tokens.push(lastNumber);
                lastNumber = '';
            }
        }
        if (isOperation(char) || char === '(' || char === ')') {
            tokens.push(char);
        }
    }
    if (lastNumber.length > 0) {
        tokens.push(lastNumber);
    }
    return tokens;
}

function compile(str) {
    const output = [];
    const stack = [];
    const tokens = tokenize(str);
    let previousToken = null;

    for (const token of tokens) {
        if (isNumeric(token)) {
            output.push(token);
        } else if (isOperation(token)) {
            const isUnaryMinus = token === '-' && (
                previousToken === null ||
                isOperation(previousToken) ||
                previousToken === '('
            );

            if (isUnaryMinus) {
                stack.push('u-');
                previousToken = token;
                continue;
            }

            while (
                stack.length > 0 &&
                (isOperation(stack.at(-1)) || stack.at(-1) === 'u-') &&
                priority(stack.at(-1)) >= priority(token)
            ) {
                output.push(stack.pop());
            }
            stack.push(token);
        } else if (token === '(') {
            stack.push(token);
        } else if (token === ')') {
            while (stack.length > 0 && stack[stack.length - 1] !== '(') {
                output.push(stack.pop());
            }
            if (stack.length === 0) {
                throw new Error('Некорректное выражение');
            }
            stack.pop();
        }
        previousToken = token;
    }
    while (stack.length > 0) {
        if (stack.at(-1) === '(') {
            throw new Error('Некорректное выражение');
        }
        output.push(stack.pop());
    }
    return output.join(' ');
}

function evaluate(str) {
    const stack = [];

    for (const token of str.trim().split(/\s+/)) {
        if (isNumeric(token)) {
            stack.push(Number(token));
            continue;
        }

        if (token === 'u-') {
            if (stack.length < 1) {
                throw new Error('Некорректное выражение');
            }
            stack.push(-stack.pop());
            continue;
        }

        if (!isOperation(token) || stack.length < 2) {
            throw new Error('Некорректное выражение');
        }

        const right = stack.pop();
        const left = stack.pop();

        switch (token) {
            case '+':
                stack.push(left + right);
                break;
            case '-':
                stack.push(left - right);
                break;
            case '*':
                stack.push(left * right);
                break;
            case '/':
                stack.push(left / right);
                break;
        }
    }

    if (stack.length !== 1 || !Number.isFinite(stack[0])) {
        throw new Error('Некорректный результат');
    }

    return stack[0];
}

function clickHandler(event) {
    const button = event.target.closest('button');
    if (!button || !event.currentTarget.contains(button)) {
        return;
    }

    const screen = document.querySelector('.screen span');
    const classes = button.classList;

    if (classes.contains('clear')) {
        screen.textContent = '0';
        return;
    }

    if (classes.contains('digit')) {
        const value = button.textContent.trim();
        if (screen.textContent === '0' || screen.textContent === 'Ошибка') {
            screen.textContent = value === '.' ? '0.' : value;
        } else if (value === '.' && (
            screen.textContent === '-' ||
            isOperation(screen.textContent.at(-1))
        )) {
            screen.textContent += '0.';
        } else {
            screen.textContent += value;
        }
        return;
    }

    if (classes.contains('operation')) {
        const operation = button.textContent.trim();
        const expression = screen.textContent;

        if (expression === 'Ошибка') {
            screen.textContent = operation === '-' ? '-' : `0${operation}`;
        } else if (expression === '0' && operation === '-') {
            screen.textContent = '-';
        } else if (isOperation(expression.at(-1))) {
            screen.textContent = expression.slice(0, -1) + operation;
        } else {
            screen.textContent += operation;
        }
        return;
    }

    if (classes.contains('bracket')) {
        const bracket = button.textContent.trim();
        if (bracket === '(' && (screen.textContent === '0' || screen.textContent === 'Ошибка')) {
            screen.textContent = '(';
        } else {
            screen.textContent += bracket;
        }
        return;
    }

    if (classes.contains('result')) {
        try {
            const result = evaluate(compile(screen.textContent));
            const rounded = Math.round((result + Number.EPSILON) * 100) / 100;
            screen.textContent = String(rounded);
        } catch {
            screen.textContent = 'Ошибка';
        }
    }
}

document.querySelector('.buttons').addEventListener('click', clickHandler);
