<template>
    <Teleport to="body">

        <aside class="fc-marca-institucional">

            <svg
                class="fc-marca-simbolo"
                viewBox="0 0 40 40"
                role="img"
                aria-label="INACAP"
            >
                <path
                    fill="#D00000"
                    d="M2 2H38V38H32V15H26V38H2Z"
                />
            </svg>

            <div class="fc-marca-contenido">

                <strong>
                    Uso académico · INACAP
                </strong>

                <span>
                    Sistema de simulación · Sin validez legal
                </span>

            </div>

        </aside>

    </Teleport>
</template>

<style scoped>

.fc-marca-institucional {
    position: fixed;
    right: 18px;
    bottom: 16px;
    z-index: 9999;

    display: flex;
    align-items: center;
    gap: 18px;

    box-sizing: border-box;
    max-width: calc(100vw - 36px);

    padding: 15px 19px 15px 23px;

    background: #FFFFFF;

    border: 1px solid #E5E7EB;
    border-left: 3px solid #E30613;
    border-radius: 13px;

    box-shadow: 0 5px 22px rgba(0, 0, 0, .06);

    font-family: 'Lato', Arial, sans-serif;
    text-align: left;

    pointer-events: none;
    user-select: none;
}

.fc-marca-simbolo {
    display: block;
    width: 29px;
    height: 29px;
    flex-shrink: 0;
}

.fc-marca-contenido {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
}

.fc-marca-contenido strong {
    color: #333333;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.4;
}

.fc-marca-contenido span {
    color: #737373;
    font-size: 12px;
    font-weight: 400;
    line-height: 1.4;
}

@media (max-width: 600px) {

    .fc-marca-institucional {
        right: 10px;
        bottom: 10px;
        max-width: calc(100vw - 20px);
        padding: 10px 13px;
        gap: 12px;
    }

    .fc-marca-simbolo {
        width: 24px;
        height: 24px;
    }

    .fc-marca-contenido {
        gap: 3px;
    }

    .fc-marca-contenido strong {
        font-size: 11px;
    }

    .fc-marca-contenido span {
        font-size: 10px;
    }
}

</style>
