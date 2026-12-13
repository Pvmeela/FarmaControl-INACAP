<script setup>
defineProps({
    activas: {
        type: Boolean,
        default: true
    },
    claras: {
        type: Boolean,
        default: false
    }
})
</script>

<template>
<div class="fc-figuras" :class="{ pausadas: !activas, claras: claras }" aria-hidden="true">

                    <!-- FRASCO -->

                    <svg
                        class="elemento frasco"
                        viewBox="0 0 100 140"
                        fill="none"
                    >
                        <rect
                            x="20" y="28"
                            width="60" height="100"
                            rx="14"
                            fill="white"
                            fill-opacity=".10"
                            stroke="white"
                            stroke-opacity=".3"
                            stroke-width="2"
                        />

                        <rect
                            x="26" y="10"
                            width="48" height="23"
                            rx="5"
                            fill="white"
                            fill-opacity=".22"
                        />

                        <rect
                            x="20" y="58"
                            width="60" height="40"
                            fill="white"
                            fill-opacity=".08"
                        />

                        <path
                            d="M50 66V90M38 78H62"
                            stroke="white"
                            stroke-opacity=".4"
                            stroke-width="6"
                            stroke-linecap="round"
                        />
                    </svg>

                    <!-- CÁPSULA GRANDE -->

                    <svg
                        class="elemento capsula"
                        viewBox="0 0 80 150"
                        fill="none"
                    >
                        <rect
                            x="15" y="10"
                            width="50" height="130"
                            rx="25"
                            fill="white"
                            fill-opacity=".13"
                            stroke="white"
                            stroke-opacity=".5"
                            stroke-width="3"
                        />

                        <path
                            d="M15 75H65V115A25 25 0 0 1 15 115Z"
                            fill="white"
                            fill-opacity=".35"
                        />

                        <path
                            d="M15 75H65"
                            stroke="white"
                            stroke-opacity=".5"
                            stroke-width="2"
                        />
                    </svg>

                    <!-- CÁPSULA PEQUEÑA -->

                    <svg
                        class="elemento capsula-pequena"
                        viewBox="0 0 80 150"
                        fill="none"
                    >
                        <rect
                            x="15" y="10"
                            width="50" height="130"
                            rx="25"
                            fill="white"
                            fill-opacity=".06"
                            stroke="white"
                            stroke-opacity=".2"
                            stroke-width="3"
                        />

                        <path
                            d="M15 75H65"
                            stroke="white"
                            stroke-opacity=".3"
                            stroke-width="2"
                        />
                    </svg>

                    <!-- CRUCES FARMACÉUTICAS -->

                    <svg
                        class="elemento cruz cruz-uno"
                        viewBox="0 0 40 40"
                    >
                        <path
                            d="M15 3H25V15H37V25H25V37H15V25H3V15H15Z"
                            fill="white"
                            fill-opacity=".18"
                        />
                    </svg>

                    <svg
                        class="elemento cruz cruz-dos"
                        viewBox="0 0 40 40"
                    >
                        <path
                            d="M15 3H25V15H37V25H25V37H15V25H3V15H15Z"
                            fill="white"
                            fill-opacity=".15"
                        />
                    </svg>

                    <svg
                        class="elemento cruz cruz-tres"
                        viewBox="0 0 40 40"
                    >
                        <path
                            d="M15 3H25V15H37V25H25V37H15V25H3V15H15Z"
                            fill="white"
                            fill-opacity=".10"
                        />
                    </svg>

                    <!-- COMPRIMIDO -->

                    <svg
                        class="elemento comprimido"
                        viewBox="0 0 80 80"
                        fill="none"
                    >
                        <circle
                            cx="40" cy="40" r="33"
                            fill="white"
                            fill-opacity=".06"
                            stroke="white"
                            stroke-opacity=".18"
                            stroke-width="2"
                        />

                        <path
                            d="M17 63L63 17"
                            stroke="white"
                            stroke-opacity=".2"
                            stroke-width="3"
                        />
                    </svg>

                </div>
</template>

<style scoped>
.fc-figuras {
    position: absolute;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
    user-select: none;
    color: var(--fc-accent);
}

.fc-figuras.claras {
    color: #FFFFFF;
}

.fc-figuras [fill="white"] {
    fill: currentColor;
}

.fc-figuras [stroke="white"] {
    stroke: currentColor;
}

.elemento {
    position: absolute;
    opacity: .85;
    animation: flotar 8s ease-in-out infinite;
}

.frasco {
    width: 90px;
    top: 12%;
    right: 9%;
    --rotacion: -9deg;
    animation-delay: -1s;
}

.capsula {
    width: 82px;
    bottom: 9%;
    right: 8%;
    --rotacion: 35deg;
    animation-delay: -3s;
}

.capsula-pequena {
    width: 42px;
    top: 40%;
    right: 5%;
    --rotacion: -35deg;
    animation-delay: -5s;
}

.cruz-uno {
    width: 38px;
    top: 29%;
    right: 18%;
    --rotacion: 10deg;
    animation-delay: -2s;
}

.cruz-dos {
    width: 28px;
    bottom: 18%;
    left: 7%;
    --rotacion: 15deg;
    animation-delay: -4s;
}

.cruz-tres {
    width: 20px;
    top: 19%;
    left: 43%;
    --rotacion: -15deg;
    animation-delay: -6s;
}

.comprimido {
    width: 60px;
    bottom: 25%;
    right: 27%;
    --rotacion: 0deg;
    animation-delay: -2.5s;
}

.pausadas .elemento {
    animation-play-state: paused;
}

@keyframes flotar {
    0%, 100% {
        transform: translateY(0)
            rotate(var(--rotacion, 0deg));
    }

    50% {
        transform: translateY(-14px)
            rotate(calc(var(--rotacion, 0deg) + 5deg));
    }
}

@media (prefers-reduced-motion: reduce) {
    .elemento {
        animation: none;
        transform: rotate(var(--rotacion, 0deg));
    }
}

@media (max-width: 650px) {
    .frasco {
        width: 65px;
    }

    .capsula {
        width: 55px;
    }
}
</style>
