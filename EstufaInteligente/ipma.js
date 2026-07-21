// ── IPMA — Previsão Meteorológica ─────────────────────────

function previsaoIPMA () {

    // Identificador global do IPMA para a cidade de Leiria
    const LEIRIA_ID = 1100900;

    // Converte os códigos numéricos de tempo do IPMA em emojis visuais
    function iconeTempo(id) {
        if (id == 1) return "☀️";
        if (id == 2 || id == 3) return "🌤️";
        if (id == 4) return "☁️";
        if (id >= 7 && id <= 10) return "🌧️";
        return "🌡️"; // Ícone padrão genérico
    }

    // Lê a data (ex: 2026-06-26) e devolve a abreviatura do dia da semana
    function nomeDia(dataStr) {
        const dias = ["Dom", "Seg", "Ter", "Qua", "Qui", "Sex", "Sáb"];
        const d = new Date(dataStr);
        return dias[d.getDay()];
    }

    // Faz o pedido à API pública do IPMA para obter a previsão dos próximos 5 dias
    fetch(`https://api.ipma.pt/open-data/forecast/meteorology/cities/daily/${LEIRIA_ID}.json`)
        .then(res => res.json())
        .then(data => {

            let html = "";

            // Percorre o array de dias fornecido pela API
            data.data.forEach(d => {

                const dia = nomeDia(d.forecastDate);
                const icon = iconeTempo(d.idWeatherType);

                // Constrói a estrutura HTML (cartão) para cada dia individual
                html += `
                <div class="col-6 col-md-2">
                    <div class="weather-card">
                        <h6>${dia}</h6>
                        <div class="weather-icon">${icon}</div>
                        <p><strong>${Math.round(d.tMax)}°</strong> / ${Math.round(d.tMin)}°</p>
                        <small>${d.precipitaProb || 0}% chuva</small>
                    </div>
                </div>
                `;
            });

            // Injeta todos os cartões gerados de uma vez no elemento da página
            document.getElementById("previsao-ipma").innerHTML = html;

            // Formata e exibe a data/hora exata em que o IPMA atualizou estes dados
            const update = new Date(data.dataUpdate);
            document.getElementById("ipma-update").innerText =
                "Atualizado: " + update.toLocaleString("pt-PT");
        })
        .catch(() => {
            // Prevenção de erro: caso o servidor do IPMA falhe ou não haja internet
            document.getElementById("previsao-ipma").innerHTML =
                "<p class='text-danger'>Erro ao carregar previsão meteorológica.</p>";
        });

}