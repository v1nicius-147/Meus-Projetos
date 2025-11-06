<?php
require 'includes/conexao.php';


// Se for uma requisição AJAX, retornar apenas os produtos
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json');
    
    // Assegurar que $pdo está disponível para a requisição AJAX
    // (já foi incluído no início do arquivo, então não precisa ser incluído novamente aqui)

    $filtro_disponibilidade = isset($_GET['disponibilidade']) ? $_GET['disponibilidade'] : '';
    $filtro_preco_min = isset($_GET['preco_min']) ? (float)$_GET['preco_min'] : 0;
    $filtro_preco_max = isset($_GET['preco_max']) ? (float)$_GET['preco_max'] : 999999;

    $query = "SELECT * FROM produtos WHERE 1=1";
    $params = [];

    if ($filtro_disponibilidade === 'disponivel') {
        $query .= " AND estoque > 0";
    } elseif ($filtro_disponibilidade === 'indisponivel') {
        $query .= " AND estoque = 0";
    }

    // Buscar preço máximo para o slider, necessário para a lógica do filtro de preço
    global $pdo; // Garante que $pdo está no escopo, se necessário
    $stmt_max_ajax = $pdo->query("SELECT MAX(preco) as max_preco FROM produtos");
    $max_preco_ajax = $stmt_max_ajax->fetch(PDO::FETCH_ASSOC)['max_preco'] ?? 1000;

    if ($filtro_preco_min > 0 || $filtro_preco_max < $max_preco_ajax) {
        $query .= " AND preco BETWEEN :preco_min AND :preco_max";
        $params[':preco_min'] = $filtro_preco_min;
        $params[':preco_max'] = $filtro_preco_max;
    }

    $query .= " ORDER BY id DESC LIMIT 12";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retornar HTML dos produtos
    ob_start();
    if (count($produtos) > 0):
        foreach($produtos as $p):
            ?>
            
            <div class="bg-white shadow-sm rounded-2xl overflow-hidden hover:shadow-lg transition">
              <div class="relative">
                <img src="https://via.placeholder.com/400x400?text=Sem+Imagem"
                     alt="Produto"
                     class="w-full h-64 object-cover">
                <span class="absolute top-2 left-2 bg-red-600 text-white text-xs px-2 py-1 rounded">-50%</span>
                <?php if ($p['estoque'] > 0): ?>
                  <span class="absolute top-2 right-2 bg-green-600 text-white text-xs px-2 py-1 rounded">Em Estoque</span>
                <?php else: ?>
                  <span class="absolute top-2 right-2 bg-red-600 text-white text-xs px-2 py-1 rounded">Indisponível</span>
                <?php endif; ?>
              </div>
              <div class="p-4">
                <h3 class="text-lg font-semibold mb-2"><?= htmlspecialchars($p['nome']) ?></h3>
                <p class="text-sm text-gray-600 mb-3"><?= nl2br(htmlspecialchars(substr($p['descricao'], 0, 80))) ?></p>
                <div class="flex items-center gap-2 mb-4">
                  <span class="text-xl font-bold text-green-600">
                    R$ <?= number_format($p['preco'], 2, ',', '.') ?>
                  </span>
                  <span class="text-gray-400 line-through text-sm">
                    R$ <?= number_format($p['preco'] * 1.5, 2, ',', '.') ?>
                  </span>
                </div>
                <div class="text-sm text-gray-600 mb-4">
                  Estoque: <strong><?= $p['estoque'] ?></strong>
                </div>
                <div class="flex justify-between gap-2 text-sm">
                  <a href="produto.php?id=<?= $p['id'] ?>"
                     class="flex-1 bg-gray-900 text-white px-4 py-2 rounded hover:bg-gray-700 transition text-center">
                     Ver Detalhes
                  </a>
                  <?php if ($p['estoque'] > 0): ?>
                    <a href="#" onclick="abrirModal(<?= $p['id'] ?>); return false;"
                       class="flex-1 bg-green-600 text-white px-4 py-2 rounded hover:bg-green-500 transition text-center">
                       Adicionar
                    </a>
                  <?php else: ?>
                    <button disabled class="flex-1 bg-gray-400 text-white px-4 py-2 rounded cursor-not-allowed text-center">
                       Indisponível
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php
        endforeach;
    else:
        ?>
        <div class="col-span-full bg-white rounded-lg shadow-sm p-8 text-center text-gray-600">
          <svg class="w-16 h-16 mx-auto mb-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
          </svg>
          <h3 class="text-lg font-semibold mb-2">Nenhum produto encontrado</h3>
          <p>Tente ajustar os filtros para encontrar o que procura.</p>
        </div>
        <?php
    endif;
    $html = ob_get_clean();
    
    echo json_encode([
        'html' => $html,
        'count' => count($produtos)
    ]);
    exit;
}

// Inclua o header AQUI, fora do bloco AJAX
require 'includes/header.php';

// Página inicial - carregar preço máximo
$stmt_max = $pdo->query("SELECT MAX(preco) as max_preco FROM produtos");
$max_preco = $stmt_max->fetch(PDO::FETCH_ASSOC)['max_preco'] ?? 1000;

// Buscar produtos iniciais
$stmt = $pdo->query("SELECT * FROM produtos ORDER BY id DESC LIMIT 12");
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<div class="modal-overlay" onclick="fecharModal()"></div>
<div class="modal-overlay-carrinho" onclick="fecharModalCarrinho()"></div>

<div id="modal-carrinho" class="modal-carrinho-sidebar">
    <!-- Cabeçalho do Modal -->
    <div class="flex justify-between items-center pb-4 border-b">
        <h2 class="text-xl font-bold">ESCOLHER OPÇÕES</h2>
        <button onclick="fecharModal()" class="text-gray-500 hover:text-gray-900 transition">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>
    
    <!-- Conteúdo Principal do Modal -->
    <div class="modal-content">
  
<!-- Mensagem de Sucesso -->
<div id="mensagem-sucesso" class="bg-green-600 text-white p-3 mt-4 rounded-lg flex items-center justify-between" style="display: none;">
	    <span class="flex items-center">
	        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
	        ITEM ADICIONADO AO CARRINHO!
	    </span>
	    <a href="#" onclick="abrirModalCarrinho(); fecharModal(); return false;" class="text-white underline font-semibold hover:text-gray-100">Ver carrinho</a>
	</div>
    
  <div class="flex mt-4">
    <img id="produto-imagem" class="w-24 h-24 object-cover rounded mr-4">
    <div>
        <p class="text-sm text-gray-500">MINHA LOJA</p>
        <h3 id="produto-nome" class="text-lg font-semibold"></h3>
        <p class="text-xl font-bold text-green-600" id="produto-preco"></p>
        <p class="text-gray-400 line-through text-sm" id="produto-preco-antigo"></p>
    </div>
</div>
  
  

  
<label class="mt-6 block font-semibold">Quantidade:</label>
<div class="flex items-center border rounded-lg w-32 mt-2">
    <button id="btn-qty-minus" class="p-2 text-gray-600 hover:bg-gray-100 rounded-l-lg transition" onclick="mudarQuantidade(-1)">-</button>
    <input type="number" id="quantidade" min="1" value="1"
           class="w-full text-center border-none focus:ring-0" readonly>
    <button id="btn-qty-plus" class="p-2 text-gray-600 hover:bg-gray-100 rounded-r-lg transition" onclick="mudarQuantidade(1)">+</button>
</div>

<button id="btn-add-final" onclick="" 
			          class="w-full bg-green-600 text-white py-3 rounded mt-6 font-bold hover:bg-green-700 transition">
			    ADICIONAR AO CARRINHO
			  </button>
        <!-- Link Ver Detalhes -->
        <div class="text-center mt-4">
            <a id="ver-detalhes-link" href="#" class="text-sm text-gray-500 hover:text-gray-900 underline">Ver detalhes</a>
        </div>
    </div> <!-- Fecha modal-content -->
</div>

<body class="bg-gray-50 text-gray-800">
  <!-- Banner -->
  <section class="bg-gradient-to-r from-gray-900 to-black text-white py-16 section">
    <img src="./Imagens/Logo.png" alt="Logo da Loja" class="logo-img">
  </section>

  <!-- Container Principal -->
  <main class="max-w-7xl mx-auto px-4 py-10">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-8">

      <!-- Sidebar de Filtros -->
      <aside class="md:col-span-1">
        <div class="bg-white rounded-lg shadow-sm p-6 sticky top-4">
          <h3 class="text-lg font-bold mb-6">FILTROS</h3>

          <!-- Filtro de Disponibilidade -->
          <div class="filter-section">
            <div class="filter-header" onclick="toggleFilter(this)">
              <h4 class="font-semibold text-gray-900">Disponibilidade</h4>
              <svg class="chevron w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
              </svg>
            </div>
            <div class="filter-content mt-4">
              <label class="flex items-center mb-3 cursor-pointer">
                <input type="radio" name="disponibilidade" value="" class="mr-3" checked onchange="aplicarFiltros()">
                <span class="text-sm">Todos</span>
              </label>
              <label class="flex items-center mb-3 cursor-pointer">
                <input type="radio" name="disponibilidade" value="disponivel" class="mr-3" onchange="aplicarFiltros()">
                <span class="text-sm">Em Estoque</span>
              </label>
              <label class="flex items-center cursor-pointer">
                <input type="radio" name="disponibilidade" value="indisponivel" class="mr-3" onchange="aplicarFiltros()">
                <span class="text-sm">Fora de Estoque</span>
              </label>
            </div>
          </div>

          <!-- Filtro de Preço -->
          <div class="filter-section">
            <div class="filter-header" onclick="toggleFilter(this)">
              <h4 class="font-semibold text-gray-900">Preço</h4>
              <svg class="chevron w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
              </svg>
            </div>
            <div class="filter-content mt-4">
              <div class="mb-4">
                <label class="text-sm font-medium mb-2 block">Preço Mínimo</label>
                <input type="range" id="preco_min" name="preco_min" min="0" max="<?= $max_preco ?>" 
                  value="0" class="price-slider w-full" onchange="aplicarFiltros()">
                <span id="preco_min_valor" class="text-sm text-gray-600">R$ 0,00</span>
              </div>
              <div>
                <label class="text-sm font-medium mb-2 block">Preço Máximo</label>
                <input type="range" id="preco_max" name="preco_max" min="0" max="<?= $max_preco ?>" 
                  value="<?= $max_preco ?>" class="price-slider w-full" onchange="aplicarFiltros()">
                <span id="preco_max_valor" class="text-sm text-gray-600">R$ <?= number_format($max_preco, 2, ',', '.') ?></span>
              </div>
            </div>
          </div>

          <!-- Botão Limpar Filtros -->
          <button onclick="limparFiltros()" class="w-full mt-6 bg-gray-200 text-gray-900 px-4 py-2 rounded hover:bg-gray-300 transition text-sm font-medium">
            Limpar Filtros
          </button>
        </div>
      </aside>

      <!-- Produtos -->
      <div class="md:col-span-3">
        <div class="mb-6">
          <h2 class="text-2xl font-bold">Destaques</h2>
          <p class="text-sm text-gray-600 mt-1">
            <span id="produto-count"><?= count($produtos) ?></span> produto(s) encontrado(s)
          </p>
        </div>

        <div id="produtos-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <?php if (count($produtos) > 0): ?>
            <?php foreach($produtos as $p): ?>
              <div class="bg-white shadow-sm rounded-2xl overflow-hidden hover:shadow-lg transition">
                <div class="relative">
                  <img src="https://via.placeholder.com/400x400?text=Sem+Imagem"
                       alt="Produto"
                       class="w-full h-64 object-cover">
                  <span class="absolute top-2 left-2 bg-red-600 text-white text-xs px-2 py-1 rounded">-50%</span>
                  <?php if ($p['estoque'] > 0): ?>
                    <span class="absolute top-2 right-2 bg-green-600 text-white text-xs px-2 py-1 rounded">Em Estoque</span>
                  <?php else: ?>
                    <span class="absolute top-2 right-2 bg-red-600 text-white text-xs px-2 py-1 rounded">Indisponível</span>
                  <?php endif; ?>
                </div>
                <div class="p-4">
                  <h3 class="text-lg font-semibold mb-2"><?= htmlspecialchars($p['nome']) ?></h3>
                  <p class="text-sm text-gray-600 mb-3"><?= nl2br(htmlspecialchars(substr($p['descricao'], 0, 80))) ?></p>
                  <div class="flex items-center gap-2 mb-4">
                    <span class="text-xl font-bold text-green-600">
                      R$ <?= number_format($p['preco'], 2, ',', '.') ?>
                    </span>
                    <span class="text-gray-400 line-through text-sm">
                      R$ <?= number_format($p['preco'] * 1.5, 2, ',', '.') ?>
                    </span>
                  </div>
                  <div class="text-sm text-gray-600 mb-4">
                    Estoque: <strong><?= $p['estoque'] ?></strong>
                  </div>
                  <div class="flex justify-between gap-2 text-sm">
                    <a href="produto.php?id=<?= $p['id'] ?>"
                       class="flex-1 bg-gray-900 text-white px-4 py-2 rounded hover:bg-gray-700 transition text-center">
                       Ver Detalhes
                    </a>
                    <?php if ($p['estoque'] > 0): ?>
                   <button 
 onclick="abrirModal(<?= $p['id'] ?>)" 
  class="flex-1 bg-green-600 text-white px-4 py-2 rounded hover:bg-green-500 text-center">
  Adicionar
</button>
                    <?php else: ?>
                      <button disabled class="flex-1 bg-gray-400 text-white px-4 py-2 rounded cursor-not-allowed text-center">
                         Indisponível
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="col-span-full bg-white rounded-lg shadow-sm p-8 text-center text-gray-600">
              <svg class="w-16 h-16 mx-auto mb-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
              </svg>
              <h3 class="text-lg font-semibold mb-2">Nenhum produto encontrado</h3>
              <p>Tente ajustar os filtros para encontrar o que procura.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </main>

  <!-- Rodapé -->
  <footer class="bg-gray-900 text-gray-400 text-center py-6 mt-10">
    <p>&copy; <?= date('Y') ?> VX Street — Todos os direitos reservados.</p>
  </footer>
 <style>
.section{
   display: flex;
    justify-content: center; /* centraliza na horizontal */
    align-items: center;     /* centraliza na vertical */
    height: 50vh;           /* ocupa 100% da altura da tela */
  
}



.logo-img {
  width: 300px; /* Largura padrão para a logo */
  height: 300px; /* Altura padrão para a logo */
  object-fit: contain; /* Garante que a imagem se ajuste sem cortar */
  text-align: center;
}


.filter-section {
  border-bottom: 1px solid #e5e7eb;
  padding: 1rem 0;
}

.filter-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  cursor: pointer;
  user-select: none;
}

.filter-header:hover {
  color: #374151;
}

.filter-content {
  max-height: 500px;
  overflow: hidden;
  transition: max-height 0.3s ease;
}

.filter-content.collapsed {
  max-height: 0;
  display: none;
}

.chevron {
  transition: transform 0.3s ease;
}

.chevron.rotated {
  transform: rotate(180deg);
}

.price-slider {
  width: 100%;
  height: 6px;
  border-radius: 3px;
  background: #e5e7eb;
  outline: none;
}

.price-slider::-webkit-slider-thumb {
  -webkit-appearance: none;
  appearance: none;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #1f2937;
  cursor: pointer;
}

.price-slider::-moz-range-thumb {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #1f2937;
  cursor: pointer;
  border: none;
}

.loading {
  opacity: 0.6;
  pointer-events: none;
}

.spinner {
  display: inline-block;
  width: 20px;
  height: 20px;
  border: 3px solid rgba(0,0,0,.1);
  border-radius: 50%;
  border-top-color: #1f2937;
  animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

#modal-carrinho {
  position: fixed;
  top: 0;
  right: -400px;
  width: 400px;
  height: 100vh;
  background: #fff;
  box-shadow: -4px 0 20px rgba(0,0,0,0.15);
  transition: 0.3s;
  padding: 20px;
  z-index: 9999;
}
#modal-carrinho.active {
  right: 0;
}
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.5);
  display: none;
  z-index: 9998;
}
.modal-overlay.active {
  display: block;
}

  /* Estilos para o Modal/Sidebar */
  .modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 40; /* Tailwind z-40 */
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s, visibility 0.3s;
  }
  .modal-overlay.active {
    opacity: 1;
    visibility: visible;
  }

  .modal-carrinho-sidebar {
    position: fixed;
    top: 0;
    right: 0;
    width: 100%;
    max-width: 450px; /* Largura da sidebar */
    height: 100%;
    background-color: white;
    z-index: 50; /* Tailwind z-50 */
    transform: translateX(100%);
    transition: transform 0.3s ease-out;
    padding: 20px;
    box-shadow: -2px 0 10px rgba(0, 0, 0, 0.1);
    overflow-y: auto;
  }
  .modal-carrinho-sidebar.active {
    transform: translateX(0);
  }
  
  .modal-content {
    padding-top: 10px; /* Espaçamento após o cabeçalho */
  }
  
  .modal-overlay-carrinho {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 40; /* Tailwind z-40 */
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s, visibility 0.3s;
  }
  .modal-overlay-carrinho.active {
    opacity: 1;
    visibility: visible;
  }

  /* Estilos para os botões de tamanho */
  .size-button {
    padding: 8px 12px;
    border: 1px solid #d1d5db; /* gray-300 */
    border-radius: 6px; /* rounded-lg */
    cursor: pointer;
    font-weight: 500;
    transition: all 0.2s;
  }
  .size-button:hover {
    border-color: #10b981; /* green-500 */
  }
  .size-button.selected {
    background-color: #10b981; /* green-500 */
    color: white;
    border-color: #10b981;
  }
  .size-button.selected::before {
    content: '✓';
    margin-right: 4px;
  }
#modal-carrinho-final {
    display: flex;
    flex-direction: column;
}


 </style>
 
<script>
    // Toggle dos filtros
    function toggleFilter(header) {
      const content = header.nextElementSibling;
      const chevron = header.querySelector('.chevron');
      
      content.classList.toggle('collapsed');
      chevron.classList.toggle('rotated');
    }

    // Atualizar valores dos sliders
    document.getElementById('preco_min').addEventListener('input', function() {
      document.getElementById('preco_min_valor').textContent = 
        'R$ ' + parseFloat(this.value).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    });

    document.getElementById('preco_max').addEventListener('input', function() {
      document.getElementById('preco_max_valor').textContent = 
        'R$ ' + parseFloat(this.value).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    });

    // Aplicar filtros com AJAX
    function aplicarFiltros() {
      const disponibilidade = document.querySelector('input[name="disponibilidade"]:checked').value;
      const preco_min = document.getElementById('preco_min').value;
      const preco_max = document.getElementById('preco_max').value;

      const container = document.getElementById('produtos-container');
      container.classList.add('loading');

      const params = new URLSearchParams({
        ajax: '1',
        disponibilidade: disponibilidade,
        preco_min: preco_min,
        preco_max: preco_max
      });

      fetch('index.php?' + params.toString())
        .then(response => response.json())
        .then(data => {
          container.innerHTML = data.html;
          document.getElementById('produto-count').textContent = data.count;
          container.classList.remove('loading');
        })
        .catch(error => {
          console.error('Erro:', error);
          container.classList.remove('loading');
        });
    }

    // Limpar filtros
    function limparFiltros() {
      document.querySelector('input[name="disponibilidade"][value=""]').checked = true;
      document.getElementById('preco_min').value = 0;
      document.getElementById('preco_max').value = <?= $max_preco ?>;
      
      document.getElementById('preco_min_valor').textContent = 'R$ 0,00';
      document.getElementById('preco_max_valor').textContent = 'R$ <?= number_format($max_preco, 2, ',', '.') ?>';
      
      aplicarFiltros();
    }

    // Inicializar sliders com valores corretos ao carregar a página
    document.addEventListener('DOMContentLoaded', function() {
        const precoMinSlider = document.getElementById('preco_min');
        const precoMaxSlider = document.getElementById('preco_max');
        const precoMinValorSpan = document.getElementById('preco_min_valor');
        const precoMaxValorSpan = document.getElementById('preco_max_valor');

        // Define o valor inicial do slider de preço máximo com base no PHP
        precoMaxSlider.value = <?= $max_preco ?>;

        // Atualiza os textos dos valores iniciais
        precoMinValorSpan.textContent = 'R$ ' + parseFloat(precoMinSlider.value).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        precoMaxValorSpan.textContent = 'R$ ' + parseFloat(precoMaxSlider.value).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    });

let produtoSelecionado = {};

function formatarPreco(valor) {
    return 'R$ ' + parseFloat(valor).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function mudarQuantidade(delta) {
    const input = document.getElementById('quantidade');
    let quantidade = parseInt(input.value) + delta;
    if (quantidade < 1) quantidade = 1;
    input.value = quantidade;
}

function abrirModal(id) {
	    // Resetar quantidade
	    document.getElementById('quantidade').value = 1;
	    
	    // Esconder a mensagem de sucesso
	    document.getElementById('mensagem-sucesso').style.display = 'none';
	    // Mostrar o botão de adicionar
	    document.getElementById('btn-add-final').style.display = 'block';
	    
	    // Ocultar o link "Ver detalhes" inicialmente
	    document.getElementById('ver-detalhes-link').style.display = 'none';
	
	    fetch('produto_info.php?id=' + id)
	        .then(res => res.json())
	        .then(prod => {
	            if (prod.erro) {
	                console.error(prod.erro);
	                return;
	            }
	            
	            produtoSelecionado = prod;
	            
	            // Preencher dados do produto
	            document.getElementById('produto-imagem').src = prod.imagem || "https://via.placeholder.com/400x400?text=" + encodeURIComponent(prod.nome);
	            document.getElementById('produto-nome').innerText = prod.nome;
	            document.getElementById('produto-preco').innerText = prod.preco; 
	            document.getElementById('produto-preco-antigo').innerText = prod.preco_antigo;
	            
	            // Configurar ação do botão Adicionar ao Carrinho
	            document.getElementById('btn-add-final').onclick = () => adicionarCarrinho(id);
	            
	            // Configurar link "Ver detalhes" (assumindo que existe uma página produto.php)
	            document.getElementById('ver-detalhes-link').href = `produto.php?id=${id}`;
	            document.getElementById('ver-detalhes-link').style.display = 'block';
	
	            // Exibir modal
	            document.querySelector('.modal-overlay').classList.add('active');
	            document.getElementById('modal-carrinho').classList.add('active');
	        })
	        .catch(error => {
	            console.error('Erro ao buscar informações do produto:', error);
	        });
	}
function fecharModal() {
	  document.querySelector('.modal-overlay').classList.remove('active');
	  document.getElementById('modal-carrinho').classList.remove('active');
	}
	
	function fecharModalCarrinho() {
	  document.querySelector('.modal-overlay-carrinho').classList.remove('active');
	  document.getElementById('modal-carrinho-final').classList.remove('active');
	}
	
	function mudarQuantidadeCarrinho(itemId, delta) {
	    const itemElement = document.querySelector(`#cart-item-${itemId} .w-full.text-center`);
	    let currentQty = parseInt(itemElement.innerText);
	    let newQty = currentQty + delta;
	    
	    if (newQty < 1) {
	        if (!confirm('Deseja remover o item do carrinho?')) {
	            return;
	        }
	        newQty = 0; // Remove o item
	    }
	    
	    const formData = new FormData();
	    formData.append('id', itemId);
	    formData.append('qty', newQty);
	
	    fetch('carrinho_api.php?action=update', {
	        method: 'POST',
	        body: formData
	    })
	    .then(res => res.json())
	    .then(data => {
	        if (data.success) {
	            abrirModalCarrinho(); // Recarrega o carrinho para refletir a mudança
	        } else {
	            console.error('Erro ao atualizar quantidade:', data);
	        }
	    })
	    .catch(error => {
	        console.error('Erro de rede ao atualizar quantidade:', error);
	    });
	}
	
	function removerItemCarrinho(itemId) {
	    if (!confirm('Tem certeza que deseja remover este item?')) {
	        return;
	    }
	    
	    const formData = new FormData();
	    formData.append('id', itemId);
	
	    fetch('carrinho_api.php?action=remove', {
	        method: 'POST',
	        body: formData
	    })
	    .then(res => res.json())
	    .then(data => {
	        if (data.success) {
	            abrirModalCarrinho(); // Recarrega o carrinho para refletir a remoção
	        } else {
	            console.error('Erro ao remover item:', data);
	        }
	    })
	    .catch(error => {
	        console.error('Erro de rede ao remover item:', error);
	    });
	}
	
	function renderizarItemCarrinho(item) {
	    const precoTotalItem = (item.preco_unitario * item.quantidade).toFixed(2).replace('.', ',');
	    const precoAntigoTotalItem = (item.preco_antigo * item.quantidade).toFixed(2).replace('.', ',');
	    const precoUnitarioFormatado = item.preco_unitario.toFixed(2).replace('.', ',');
	    
	    return `
	        <div id="cart-item-${item.id}" class="flex border-b py-4">
	            <img src="${item.imagem}" alt="${item.nome}" class="w-24 h-24 object-cover mr-4">
	            <div class="flex-grow">
	                <p class="font-semibold">${item.nome}</p>
	                <p class="text-sm text-gray-500">${item.variacao}</p>
	                <div class="flex items-center mt-2">
	                    <div class="flex items-center border rounded-lg w-28">
	                        <button onclick="mudarQuantidadeCarrinho(${item.id}, -1)" class="p-2 text-gray-600 hover:bg-gray-100 rounded-l-lg transition">-</button>
	                        <span class="w-full text-center">${item.quantidade}</span>
	                        <button onclick="mudarQuantidadeCarrinho(${item.id}, 1)" class="p-2 text-gray-600 hover:bg-gray-100 rounded-r-lg transition">+</button>
	                    </div>
	                    <a href="#" onclick="removerItemCarrinho(${item.id}); return false;" class="text-sm text-gray-500 ml-4 hover:underline">Remover</a>
	                </div>
	            </div>
	            <div class="text-right">
	                <p class="font-bold text-lg">R$ ${precoTotalItem}</p>
	                <p class="text-gray-400 line-through text-sm">R$ ${precoAntigoTotalItem}</p>
	            </div>
	        </div>
	    `;
	}
	
	function abrirModalCarrinho() {
	    fetch('carrinho_api.php?action=get')
	        .then(res => res.json())
	        .then(data => {
	            const container = document.getElementById('cart-items-container');
	            container.innerHTML = '';
	            
	            if (data.itens && data.itens.length > 0) {
	                data.itens.forEach(item => {
	                    container.innerHTML += renderizarItemCarrinho(item);
	                });
	            } else {
	                container.innerHTML = '<p class="text-center text-gray-500">Seu carrinho está vazio.</p>';
	            }
	            
	            document.getElementById('cart-item-count-title').innerText = `${data.total_itens} ITENS`;
	            document.getElementById('cart-subtotal').innerText = `R$ ${data.subtotal}`;
	            document.getElementById('cart-total').innerText = `R$ ${data.total}`;
	            
	            document.querySelector('.modal-overlay-carrinho').classList.add('active');
	            document.getElementById('modal-carrinho-final').classList.add('active');
	        })
	        .catch(error => {
	            console.error('Erro ao buscar dados do carrinho:', error);
	        });
	}

function adicionarCarrinho(id) {
	  const qtd = document.getElementById('quantidade').value;
	  
	  const dataToSend = {
	      id: id,
	      qty: qtd
	  };
	  
  fetch('carrinho_api.php?action=add', {
      method: 'POST',
      headers: {
          'Content-Type': 'application/json',
      },
      body: JSON.stringify(dataToSend)
  })
  .then(res => {
      if (!res.ok) {
          console.error('Erro HTTP:', res.status, res.statusText);
          alert('Erro ao comunicar com o servidor. Verifique o console.');
          return Promise.reject('Erro HTTP');
      }
      return res.json();
  })
	  .then(data => {
	      if (data.success) {
	          // Sucesso na adição
	          document.getElementById('btn-add-final').style.display = 'none';
	          document.getElementById('mensagem-sucesso').style.display = 'flex';
	      } else {
	          alert('Erro ao adicionar produto ao carrinho. Tente novamente.');
	          console.error('Erro ao adicionar:', data);
	      }
	  })
	  .catch(error => {
	      alert('Erro de rede ao adicionar produto ao carrinho.');
	      console.error('Erro de rede:', error);
	  });
	}
  </script>

</body>
</html>
<div id="modal-carrinho-final" class="modal-carrinho-sidebar">
    <div class="flex justify-between items-center p-4 border-b">
        <h2 class="text-lg font-semibold"><i class="fas fa-shopping-cart mr-2"></i><span id="cart-item-count-title">0 ITENS</span></h2>
        <button onclick="fecharModalCarrinho()" class="text-gray-500 hover:text-gray-900 transition">&times;</button>
    </div>
    <div id="cart-items-container" class="p-4 flex-grow overflow-y-auto">
        <!-- Itens do carrinho serão inseridos aqui -->
    </div>
    <div class="p-4 border-t">
        <div class="flex justify-between text-lg font-bold mb-4">
            <span>SUBTOTAL</span>
            <span id="cart-subtotal">R$ 0,00</span>
        </div>
        <div class="flex justify-between text-xl font-bold mb-6">
            <span>TOTAL</span>
            <span id="cart-total">R$ 0,00</span>
        </div>
        <button class="w-full bg-green-600 text-white py-3 rounded-lg font-bold hover:bg-green-700 transition mb-3"><i class="fas fa-lock mr-2"></i>FINALIZAR COMPRA</button>
        <button onclick="fecharModalCarrinho()" class="w-full bg-white text-gray-800 border border-gray-300 py-3 rounded-lg font-bold hover:bg-gray-100 transition">&lt; CONTINUAR COMPRANDO</button>
    </div>
</div>