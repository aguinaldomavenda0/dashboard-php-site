<?php
require_once __DIR__ . '/auth.php';
require_login();
$pdo = db();

// tabela e id
$table = $_GET['tabela'] ?? null;
$id = $_GET['id'] ?? null;

if (!$table) {
    echo 'tabela obrigatória';
    exit;
}

require __DIR__ . '/tables_config.php';
if (!isset($tabelas_permitidas[$table])) {
    echo 'tabela não permitida';
    exit;
}

$tableLabel = $tabelas_permitidas[$table]['label'] ?? $table;
$tableConf = $tabelas_permitidas[$table];
$tableLabels = $tableConf['columns'];

// verificar se tabela existe
$exists = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
$exists->execute([$table]);
if (!$exists->fetch()) {
    echo 'tabela não encontrada';
    exit;
}

// colunas da tabela
$cols = $pdo->prepare("SELECT COLUMN_NAME, DATA_TYPE, COLUMN_KEY, EXTRA, COLUMN_TYPE 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? 
    ORDER BY ORDINAL_POSITION");
$cols->execute([$table]);
$columns = $cols->fetchAll();

// detectar FKs
$fksq = $pdo->prepare("SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME 
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA=DATABASE() 
      AND TABLE_NAME=? 
      AND REFERENCED_TABLE_NAME IS NOT NULL");
$fksq->execute([$table]);
$fks = $fksq->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE);

// buscar dados para edição
$values = [];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $values = $st->fetch() ?: [];
}

// gerar menu de tabelas
$menuTables = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")
    ->fetchAll(PDO::FETCH_COLUMN);
$tables = array_filter($menuTables, fn($t) => isset($tabelas_permitidas[$t]));
$menu = array_map(fn($t) => ['nome' => $t, 'script' => $tabelas_permitidas[$t]], $tables);

$title = ($id ? 'Editar' : 'Novo') . ' - ' . $tableLabel;

// Campos especiais para usuários que devem ser ignorados
$isUserTable = ($table === 'usuarios');
$ignoredFields = ['criado_em', 'atualizado_em', 'nivel_admin'];

// Função para detectar tipo de arquivo
function detectFileType($filename) {
    if (!$filename) return 'unknown';
    
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg', 'ico', 'tiff'];
    if (in_array($ext, $imageExts)) return 'image';
    
    $videoExts = ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm', 'mkv', '3gp', 'm4v', 'ogv'];
    if (in_array($ext, $videoExts)) return 'video';
    
    $audioExts = ['mp3', 'wav', 'ogg', 'flac', 'aac', 'm4a', 'wma'];
    if (in_array($ext, $audioExts)) return 'audio';
    
    $docExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'rtf', 'odt', 'ods', 'odp'];
    if (in_array($ext, $docExts)) return 'document';
    
    $archiveExts = ['zip', 'rar', '7z', 'tar', 'gz', 'bz2'];
    if (in_array($ext, $archiveExts)) return 'archive';
    
    return 'other';
}

// Função para obter ícone do tipo de arquivo
function getFileIcon($type, $filename = '') {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    switch($type) {
        case 'image':
            return '🖼️';
        case 'video':
            return '🎥';
        case 'audio':
            return '🎵';
        case 'document':
            if ($ext === 'pdf') return '📄';
            if (in_array($ext, ['doc', 'docx'])) return '📝';
            if (in_array($ext, ['xls', 'xlsx'])) return '📊';
            if (in_array($ext, ['ppt', 'pptx'])) return '📋';
            return '📄';
        case 'archive':
            return '🗜️';
        default:
            return '📁';
    }
}

ob_start();
?>

<!-- Título e navegação -->
<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
    <form method="get" class="flex items-center gap-2">
        <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
        <label class="text-sm font-medium">Tabela:</label>
        <select name="tabela" class="border rounded p-2" onchange="this.form.submit()">
            <option value="">-- selecione --</option>
            <?php foreach ($tables as $t): ?>
                <option value="<?= htmlspecialchars($t) ?>" <?= $t === $table ? 'selected' : '' ?>>
                    <?= htmlspecialchars($tabelas_permitidas[$t]['label'] ?? $t) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="table.php?tabela=<?= urlencode($table) ?>" class="px-4 py-2 bg-gray-100 rounded hover:bg-gray-200">Voltar</a>
</div>

<h2 class="text-xl font-semibold mb-6"><?= htmlspecialchars($title) ?></h2>

<!-- Formulário -->
<form 
    action="crud.php?tabela=<?= urlencode($table) ?>&acao=<?= $id ? 'update' : 'insert' ?><?= $id ? '&id=' . urlencode($id) : '' ?>" 
    method="post" 
    enctype="multipart/form-data" 
    class="bg-white p-6 rounded-lg shadow space-y-6">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <?php foreach ($columns as $c):
            $col = $c['COLUMN_NAME'];

            if ($id === null && strpos($c['EXTRA'], 'auto_increment') !== false) continue;
            if ($isUserTable && in_array($col, $ignoredFields)) continue;

            if ($id) {
                $value = $values[$col] ?? '';
                str_replace(' 00:00:00', '', $value);
                if ($isUserTable && $col === 'senha') $value = '';
            } else {
                $defaultQuery = $pdo->prepare("SELECT COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
                $defaultQuery->execute([$table, $col]);
                $default = $defaultQuery->fetchColumn();

                if (in_array($c['DATA_TYPE'], ['datetime', 'timestamp']) && $default === null) {
                    $value = date('Y-m-d H:i:s');
                } elseif ($c['DATA_TYPE'] === 'date' && $default === null) {
                    $value = date('Y-m-d');
                } else {
                    $value = $default;
                }
            }

            if (isset($fks[$col])):
                $ref = $fks[$col]['REFERENCED_TABLE_NAME'];
                $refCol = $fks[$col]['REFERENCED_COLUMN_NAME'];
                $opts = $pdo->query("SELECT * FROM `{$ref}` ORDER BY 1 DESC LIMIT 500")->fetchAll();
                ?>
                <div>
                    <label class="block text-sm font-medium mb-1"><?= htmlspecialchars($tableLabels[$col] ?? $col) ?></label>
                    <select name="<?= htmlspecialchars($col) ?>" class="w-full border rounded px-3 py-2">
                        <option value="">-- selecione --</option>
                        <?php foreach ($opts as $o): ?>
                            <option value="<?= htmlspecialchars($o[$refCol]) ?>" <?= ($o[$refCol] == $value) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(implode(' - ', array_slice($o, 0, 3))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else:
                $isEnum = $c['DATA_TYPE'] === 'enum';
                $isFile = stripos($col, 'file') !== false || 
                         stripos($col, 'image') !== false || 
                         stripos($col, 'photo') !== false || 
                         stripos($col, 'video') !== false || 
                         stripos($col, 'audio') !== false || 
                         stripos($col, 'document') !== false || 
                         stripos($col, 'anexo') !== false || 
                         stripos($col, 'upload') !== false || 
                         in_array($c['DATA_TYPE'], ['blob', 'longblob', 'mediumblob']);
                $isPassword = ($isUserTable && $col === 'senha');
                ?>
                <div>
                    <label class="block text-sm font-medium mb-1">
                        <?= htmlspecialchars($tableLabels[$col] ?? $col) ?>
                        <?php if ($isPassword && $id): ?>
                            <span class="text-sm text-gray-500">(deixe vazio para manter a senha atual)</span>
                        <?php endif; ?>
                    </label>

                    <?php if ($isFile): ?>
                        <?php if ($value): 
                            $fileType = detectFileType($value);
                            $fileIcon = getFileIcon($fileType, $value);
                            $fileName = basename($value);
                            ?>
                            <div class="mb-3 p-4 border rounded-lg bg-gray-50">
                                <div class="flex items-center gap-3">
                                    <span class="text-2xl"><?= $fileIcon ?></span>

                                    <!-- Previsualização -->
                                    <?php if ($fileType === 'image'): ?>
                                        <img src="<?= htmlspecialchars($value) ?>" 
                                             alt="preview" 
                                             class="h-16 w-16 object-cover rounded border" />
                                    <?php elseif ($fileType === 'video'): ?>
                                        <video src="<?= htmlspecialchars($value) ?>" 
                                               class="h-16 w-24 object-cover rounded border" 
                                               muted></video>
                                    <?php endif; ?>

                                    <div class="flex-1">
                                        <p class="font-medium text-sm"><?= htmlspecialchars($fileName) ?></p>
                                        <p class="text-xs text-gray-500">Arquivo atual</p>
                                    </div>

                                    <div class="flex gap-2">
                                        <?php if ($fileType === 'image'): ?>
                                            <button type="button" onclick="expandImage('<?= htmlspecialchars($value) ?>')" 
                                                    class="px-3 py-1 text-xs bg-blue-100 text-blue-700 rounded hover:bg-blue-200">
                                                Ver
                                            </button>
                                        <?php elseif ($fileType === 'video'): ?>
                                            <button type="button" onclick="expandVideo('<?= htmlspecialchars($value) ?>')" 
                                                    class="px-3 py-1 text-xs bg-green-100 text-green-700 rounded hover:bg-green-200">
                                                Reproduzir
                                            </button>
                                        <?php elseif ($fileType === 'audio'): ?>
                                            <button type="button" onclick="expandAudio('<?= htmlspecialchars($value) ?>')" 
                                                    class="px-3 py-1 text-xs bg-purple-100 text-purple-700 rounded hover:bg-purple-200">
                                                Ouvir
                                            </button>
                                        <?php elseif ($fileType === 'document'): ?>
                                            <button type="button" onclick="expandDocument('<?= htmlspecialchars($value) ?>')" 
                                                    class="px-3 py-1 text-xs bg-red-100 text-red-700 rounded hover:bg-red-200">
                                                Abrir
                                            </button>
                                        <?php endif; ?>
                                        <a href="<?= htmlspecialchars($value) ?>" target="_blank" 
                                           class="px-3 py-1 text-xs bg-gray-100 text-gray-700 rounded hover:bg-gray-200">
                                            Download
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <input type="file" name="<?= htmlspecialchars($col) ?>" 
                               class="w-full border rounded px-3 py-2 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" 
                               accept="*/*" />
                        <p class="text-xs text-gray-500 mt-1">
                            Suporte para: imagens, vídeos, áudios, documentos, arquivos compactados e outros
                        </p>

                    <?php elseif ($isEnum): ?>
                        <?php
                        preg_match_all("/'([^']+)'/", $c['COLUMN_TYPE'], $matches);
                        $enumValues = $matches[1];
                        ?>
                        <select name="<?= htmlspecialchars($col) ?>" class="w-full border rounded px-3 py-2">
                            <option value="">-- selecione --</option>
                            <?php foreach ($enumValues as $enum): ?>
                                <option value="<?= htmlspecialchars($enum) ?>" <?= ($enum == $value) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($enum) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                    <?php elseif (in_array($c['DATA_TYPE'], ['text', 'longtext', 'mediumtext'])): ?>
                        <textarea name="<?= htmlspecialchars($col) ?>" class="editor w-full border rounded px-3 py-2" rows="4"><?= htmlspecialchars(str_replace("'", "", $value)) ?></textarea>

                    <?php elseif ($isPassword): ?>
                        <input 
                            type="password" 
                            name="<?= htmlspecialchars($col) ?>" 
                            value="" 
                            class="w-full border rounded px-3 py-2" 
                            placeholder="<?= $id ? 'Nova senha (deixe vazio para manter atual)' : 'Digite a senha' ?>" 
                            <?= !$id ? 'required' : '' ?> />

                    <?php else:
                        $typeMap = [
                            'int' => 'number',
                            'tinyint' => 'number',
                            'smallint' => 'number',
                            'mediumint' => 'number',
                            'bigint' => 'number',
                            'decimal' => 'number',
                            'float' => 'number',
                            'double' => 'number',
                            'date' => 'date',
                            'datetime' => 'datetime-local',
                            'timestamp' => 'datetime-local',
                            'time' => 'time',
                            'year' => 'number'
                        ];
                        $htmlType = $typeMap[$c['DATA_TYPE']] ?? 'text';
                        ?>
                        <input 
                            type="<?= $htmlType ?>" 
                            name="<?= htmlspecialchars($col) ?>" 
                            value="<?= htmlspecialchars(($htmlType === 'datetime-local' && $value) ? str_replace(' ', 'T', $value) : str_replace("'", "", $value)) ?>" 
                            class="w-full border rounded px-3 py-2" />
                    <?php endif; ?>
                </div>
            <?php endif;
        endforeach; ?>
    </div>

    <!-- Ações -->
    <div class="flex flex-wrap gap-3 mt-6">
        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
            <?= $id ? 'Atualizar' : 'Criar' ?>
        </button>
        <a href="table.php?tabela=<?= urlencode($table) ?>" class="px-6 py-2 bg-gray-200 rounded hover:bg-gray-300 transition">
            Cancelar
        </a>
    </div>
</form>

<!-- Modais -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
    <div class="relative max-w-4xl max-h-[90vh]">
        <button onclick="closeModal('imageModal')" class="absolute -top-10 right-0 text-white text-2xl font-bold hover:text-gray-300">✕ Fechar</button>
        <img id="modalImg" src="" alt="Imagem ampliada" class="max-h-[90vh] max-w-full rounded shadow-lg" />
    </div>
</div>

<div id="videoModal" class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
    <div class="relative max-w-4xl max-h-[90vh]">
        <button onclick="closeModal('videoModal')" class="absolute -top-10 right-0 text-white text-2xl font-bold hover:text-gray-300">✕ Fechar</button>
        <video id="modalVideo" controls class="max-h-[90vh] max-w-full rounded shadow-lg">
            <source src="" type="video/mp4">
            Seu navegador não suporta vídeo HTML5.
        </video>
    </div>
</div>

<div id="audioModal" class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
    <div class="relative bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <button onclick="closeModal('audioModal')" class="absolute top-2 right-2 text-gray-600 text-2xl font-bold hover:text-gray-800">✕</button>
        <div class="mt-6">
            <h3 class="text-lg font-medium mb-4">Reprodutor de Áudio</h3>
            <audio id="modalAudio" controls class="w-full">
                <source src="" type="audio/mpeg">
                Seu navegador não suporta áudio HTML5.
            </audio>
        </div>
    </div>
</div>

<div id="documentModal" class="fixed inset-0 bg-black bg-opacity-70 hidden items-center justify-center z-50">
    <div class="relative w-full max-w-5xl h-[90vh] mx-4 bg-white rounded shadow-lg overflow-hidden">
        <button onclick="closeModal('documentModal')" class="absolute -top-10 right-0 text-white text-2xl font-bold hover:text-gray-300">✕ Fechar</button>
        <iframe id="modalDocument" src="" class="w-full h-full" frameborder="0"></iframe>
    </div>
</div>

<!-- Scripts CKEditor 5 + JS dos modais -->
<script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
<script>
// Inicializar CKEditor em todos os textareas com classe 'editor'
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll('textarea.editor').forEach(el => {
        ClassicEditor.create(el, {
            toolbar: [
                'heading',
                '|',
                'bold', 'italic', 'underline',
                'fontSize',
                '|',
                'numberedList', 'bulletedList',
                '|',
                'undo', 'redo'
            ],
            fontSize: {
                options: [
                    9,
                    11,
                    13,
                    'default',
                    17,
                    19,
                    21,
                    24,
                    30,
                    36
                ],
                supportAllValues: false
            }
        }).then(editor => {
            el.ckeditorInstance = editor;
        }).catch(error => {
            console.error(error);
        });
    });

    // Sincronizar conteúdo do CKEditor antes de enviar o formulário
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', () => {
            document.querySelectorAll('textarea.editor').forEach(textarea => {
                if (textarea.ckeditorInstance) {
                    textarea.value = textarea.ckeditorInstance.getData();
                }
            });
        });
    });
});

// Funções dos modais
function expandImage(src) {
    document.getElementById('modalImg').src = src;
    document.getElementById('imageModal').classList.remove('hidden');
    document.getElementById('imageModal').classList.add('flex');
}

function expandVideo(src) {
    document.getElementById('modalVideo').src = src;
    document.getElementById('videoModal').classList.remove('hidden');
    document.getElementById('videoModal').classList.add('flex');
}

function expandAudio(src) {
    document.getElementById('modalAudio').src = src;
    document.getElementById('audioModal').classList.remove('hidden');
    document.getElementById('audioModal').classList.add('flex');
}

function expandDocument(src) {
    document.getElementById('modalDocument').src = src;
    document.getElementById('documentModal').classList.remove('hidden');
    document.getElementById('documentModal').classList.add('flex');
}

function closeModal(id) {
    const modal = document.getElementById(id);
    modal.classList.add('hidden');
    modal.classList.remove('flex');

    if (id === 'videoModal') {
        const video = document.getElementById('modalVideo');
        video.pause();
        video.src = '';
    }
    if (id === 'audioModal') {
        const audio = document.getElementById('modalAudio');
        audio.pause();
        audio.src = '';
    }
    if (id === 'imageModal') {
        document.getElementById('modalImg').src = '';
    }
    if (id === 'documentModal') {
        document.getElementById('modalDocument').src = '';
    }
}
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/templates/layout.php';
?>
