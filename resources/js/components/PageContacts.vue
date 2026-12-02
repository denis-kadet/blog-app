<template>
    <div class="container py-5">
        <header class="mb-4">
            <h1 class="display-6 fw-bold">Контакты</h1>
            <p class="text-secondary mb-0">
                Расскажите о задаче — отвечу в течение рабочего дня.
            </p>
        </header>

        <div class="row g-4">
            <!-- Форма -->
            <div class="col-lg-8">
                <form ref="form" class="p-4 bg-white rounded-3 shadow-sm" @reset="resetForm">
                    <fieldset class="mb-4">
                        <legend class="h6 text-capitalize mb-3">Какая услуга вам нужна?</legend>
                        <div class="d-flex flex-wrap gap-3">
                            <div v-for="service in services" :key="service.id" class="form-check">
                                <input
                                    :id="'service-' + service.id"
                                    v-model="form.services"
                                    class="form-check-input"
                                    type="checkbox"
                                    :value="String(service.id)"
                                />
                                <label class="form-check-label" :for="'service-' + service.id">
                                    {{ service.name }}
                                </label>
                            </div>
                        </div>
                    </fieldset>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="firstname" class="form-label">Имя <span class="text-danger">*</span></label>
                            <input
                                id="firstname"
                                v-model="form.firstname"
                                type="text"
                                class="form-control"
                                :class="{ 'is-invalid': errors.firstname }"
                                placeholder="Иван"
                                required
                            />
                            <div v-if="errors.firstname" class="invalid-feedback">{{ errors.firstname }}</div>
                        </div>

                        <div class="col-md-6">
                            <label for="lastname" class="form-label">Фамилия</label>
                            <input
                                id="lastname"
                                v-model="form.lastname"
                                type="text"
                                class="form-control"
                                :class="{ 'is-invalid': errors.lastname }"
                                placeholder="Петров"
                            />
                            <div v-if="errors.lastname" class="invalid-feedback">{{ errors.lastname }}</div>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label">E-mail <span class="text-danger">*</span></label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                class="form-control"
                                :class="{ 'is-invalid': errors.email }"
                                placeholder="ivan@example.com"
                                required
                            />
                            <div v-if="errors.email" class="invalid-feedback">{{ errors.email }}</div>
                        </div>

                        <div class="col-md-6">
                            <label for="telephone" class="form-label">Телефон <span class="text-danger">*</span></label>
                            <input
                                id="telephone"
                                v-model="form.telephone"
                                type="tel"
                                class="form-control"
                                :class="{ 'is-invalid': errors.telephone }"
                                placeholder="+7 (999) 123-45-67"
                                @blur="formatPhone"
                                required
                            />
                            <div v-if="errors.telephone" class="invalid-feedback">{{ errors.telephone }}</div>
                        </div>

                        <div class="col-12">
                            <label for="descr" class="form-label">Сообщение</label>
                            <textarea
                                id="descr"
                                v-model="form.descr"
                                class="form-control"
                                :class="{ 'is-invalid': errors.descr }"
                                rows="4"
                                placeholder="Коротко о задаче: что нужно сделать и в какие сроки"
                            ></textarea>
                            <div v-if="errors.descr" class="invalid-feedback">{{ errors.descr }}</div>
                        </div>
                    </div>

                    <div v-if="success" class="alert alert-success mt-3 mb-0" role="alert">
                        Спасибо! Сообщение отправлено — свяжусь с вами в ближайшее время.
                    </div>

                    <div v-if="generalError" class="alert alert-danger mt-3 mb-0" role="alert">
                        {{ generalError }}
                    </div>

                    <div class="text-end mt-4">
                        <button class="btn btn-dark px-4" type="submit" :disabled="sending" @click.prevent="submit">
                            <span v-if="sending" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                            Отправить
                        </button>
                    </div>
                </form>
            </div>

            <!-- Контактная информация -->
            <div class="col-lg-4">
                <div class="p-4 bg-dark text-white rounded-3 h-100">
                    <h2 class="h5 mb-4">Контактная информация</h2>

                    <ul class="list-unstyled mb-4">
                        <li class="d-flex align-items-start mb-3">
                            <span class="opacity-50 me-3">✆</span>
                            <a href="tel:+79998068959" class="text-white text-decoration-none">
                                +7 (999) 806-89-59
                            </a>
                        </li>
                        <li class="d-flex align-items-start mb-3">
                            <span class="opacity-50 me-3">✉</span>
                            <a href="mailto:max.nesh@yandex.ru" class="text-white text-decoration-none">
                                max.nesh@yandex.ru
                            </a>
                        </li>
                        <li class="d-flex align-items-start mb-3">
                            <span class="opacity-50 me-3">⌖</span>
                            <span>Московская область, Орехово-Зуево</span>
                        </li>
                    </ul>

                    <p class="small text-white-50 mb-0">
                        Отвечаю по будням с 10:00 до 19:00 (МСК).
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';
import route from '../route';

export default {
    name: 'PageContacts',
    data() {
        return {
            form: {
                email: '',
                firstname: '',
                lastname: '',
                telephone: '',
                descr: '',
                services: [],
            },
            errors: {},
            generalError: null,
            success: false,
            sending: false,
            services: [
                { id: 1, name: 'Разработка сайта' },
                { id: 2, name: 'Веб-дизайн' },
                { id: 3, name: 'Доработка проекта' },
                { id: 4, name: 'Другое' },
            ],
        };
    },
    mounted() {
        document.title = 'Контакты';
    },
    methods: {
        async submit() {
            this.errors = {};
            this.generalError = null;
            this.success = false;
            this.sending = true;

            try {
                await axios.get('/sanctum/csrf-cookie');

                await axios.post(route('contacts'), {
                    firstname: this.form.firstname,
                    lastname: this.form.lastname,
                    email: this.form.email,
                    telephone: this.digitsOnly(this.form.telephone),
                    descr: this.form.descr,
                    services: JSON.stringify(this.form.services),
                });

                this.success = true;
                this.$refs.form.reset();
            } catch (error) {
                const data = error.response && error.response.data;

                if (data && data.errors && typeof data.errors === 'object') {
                    // Ошибки валидации приходят по полям.
                    this.errors = Object.fromEntries(
                        Object.entries(data.errors).map(([key, value]) => [
                            key,
                            Array.isArray(value) ? value[0] : value,
                        ])
                    );
                } else {
                    this.generalError =
                        (data && (data.errors || data.message)) || 'Не удалось отправить сообщение. Попробуйте позже.';
                }
            } finally {
                this.sending = false;
            }
        },
        resetForm() {
            this.form = {
                email: '',
                firstname: '',
                lastname: '',
                telephone: '',
                descr: '',
                services: [],
            };
            this.errors = {};
        },
        /**
         * Оставляет только цифры: сервер ждёт номер без форматирования.
         */
        digitsOnly(value) {
            return String(value || '').replace(/\D/g, '');
        },
        /**
         * Приводит номер к виду +7 (999) 123-45-67 на выходе из поля.
         */
        formatPhone() {
            const digits = this.digitsOnly(this.form.telephone);

            if (!digits) {
                return;
            }

            const normalized = digits.replace(/^8/, '7');
            const body = normalized.replace(/^7/, '');

            this.form.telephone =
                '+7' +
                (body.slice(0, 3) ? ' (' + body.slice(0, 3) : '') +
                (body.slice(3, 6) ? ') ' + body.slice(3, 6) : '') +
                (body.slice(6, 8) ? '-' + body.slice(6, 8) : '') +
                (body.slice(8, 10) ? '-' + body.slice(8, 10) : '');
        },
    },
};
</script>
