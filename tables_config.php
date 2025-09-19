<?php
// tables_config.php
// Configuração de tabelas permitidas, labels e colunas visíveis
$tabelas_permitidas = [
   
    'products' => [
        'label' => 'Produtos',
        'columns' => [
            'id'          => 'ID',
            'category_id'      => 'Categoria',
            'photo1'  => 'Primeira Imagem',
            'photo2'  => 'Segunda Imagem',
            'photo3'  => 'Terceira Imagem',
            'name' => 'Nome',
            'price' => 'Preço',
            'descr' => 'Preço',
        ],
        'visible' => ['id', 'photo1', 'photo2', 'photo3', 'category_id', 'name', 'price'],
        'relations' => [
            'categoria' => [
                'tabela' => 'categoria',
                'coluna' => 'nome' // ou email, ou outro identificador
            ]
        ] 
    ],
    'slides' => [
        'label' => 'Slides Site',
        'columns' => [
            'id'          => 'ID',
            'photo'  => 'Imagem', 
            'title' => 'Nome', 
            'description' => 'Descrição',
        ],
        'visible' => ['id', 'photo', 'title'] 
    ],
    'services' => [
        'label' => 'Serviços',
        'columns' => [
            'id'          => 'ID',
            'category_id'      => 'Categoria',
            'photo1'  => 'Primeira Imagem',
            'photo2'  => 'Segunda Imagem',
            'photo3'  => 'Terceira Imagem',
            'description' => 'Descrição',
            'name' => 'Nome',
            'price' => 'Preço',
            'descr' => 'Preço',
        ],
        'visible' => ['id', 'photo1', 'name', 'price', 'category_id'],
        'relations' => [
            'categoria' => [
                'tabela' => 'categoria',
                'coluna' => 'nome' // ou email, ou outro identificador
            ]
        ]  
    ],
    'categoria' => [
        'label' => 'Categorias',
        'columns' => [
            'id'          => 'ID',
            'nome'      => 'Nome'              
        ],
        'visible' => ['id', 'nome'] 
    ],
    'site_info' => [
        'label' => 'Informações do Website',
        'columns' => [
            'id'          => 'ID',
            'site_name'      => 'Nome',
            'image'      => 'Logotipo'              
        ],
        'visible' => ['id','image', 'site_name'] 
    ],
    'clientes' => [
        'label' => 'Clientes',
        'columns' => [
            'id'          => 'ID',
            'nome'      => 'Nome',
            'descricao'      => 'Descrição',
            'image'      => 'Logotipo'              
        ],
        'visible' => ['id','image', 'nome'] 
    ],
    'portfolio' => [
        'label' => 'Portfólio',
        'columns' => [
            'id'          => 'ID',
            'name'      => 'Nome',             
            'file'      => 'Ficheiro',             
            'descricao'      => 'Descrição',             
        ],
        'visible' => ['id', 'name'] 
    ],
    'usuarios' => [
        'label' => 'Usuários',
        'columns' => [
            'id'          => 'ID',
            'nome'      => 'Nome',             
            'file'      => 'Ficheiro',             
            'descricao'      => 'Descrição',             
        ],
        'visible' => ['id', 'nome'] 
    ],
    // ...
]
?>