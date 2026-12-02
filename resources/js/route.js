import routes from './routes.json';

/**
 * Возвращает URL по имени маршрута Laravel.
 *
 * route('users.show', 5) -> '/api_v1/users/5'
 */
export default function route() {
    const args = Array.prototype.slice.call(arguments);
    const name = args.shift();

    if (routes[name] === undefined) {
        console.log('Error: route "' + name + '" does not exist');

        return undefined;
    }

    return (
        '/' +
        routes[name]
            .split('/')
            .map(function (str) {
                if (str[0] === '{') {
                    return args.shift();
                }

                return str;
            })
            .join('/')
    );
}
