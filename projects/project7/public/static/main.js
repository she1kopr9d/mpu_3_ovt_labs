function priority(operation) {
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
    for (const token of tokenize(str)) {
        if (isNumeric(token)) {
            output.push(token);
        } else if (isOperation(token)) {
            while (
                stack.length > 0 &&
                isOperation(stack.at(-1)) &&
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
            stack.pop();
        }
    }
    while (stack.length > 0) {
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
        screen.textContent = '';
        return;
    }

    if (classes.contains('digit') || classes.contains('operation') || classes.contains('bracket')) {
        screen.textContent += button.textContent.trim();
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
