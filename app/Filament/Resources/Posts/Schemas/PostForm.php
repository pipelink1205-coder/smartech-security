<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Models\Post;
use App\Support\Filament\PublicAssetUpload;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contenido')
                    ->description('Solo información real: no publique cifras, clientes ni ofertas que no existan.')
                    ->columns(2)
                    ->schema([
                        Select::make('type')
                            ->label('Tipo')
                            ->options(Post::TYPES)
                            ->default(Post::TYPE_NOTICIA)
                            ->required()
                            ->native(false),
                        Select::make('service_id')
                            ->label('Servicio relacionado (opcional)')
                            ->relationship('service', 'name', fn ($query) => $query->orderBy('order'))
                            ->searchable()
                            ->preload()
                            ->helperText('Si elige un servicio, la publicación también aparece dentro de esa página.'),
                        TextInput::make('title')
                            ->label('Título')
                            ->required()
                            ->maxLength(120)
                            ->columnSpanFull(),
                        TextInput::make('slug')
                            ->label('Dirección (URL)')
                            ->prefix('/novedades/')
                            ->helperText('Déjelo vacío y se genera solo a partir del título.')
                            ->alphaDash()
                            ->maxLength(140)
                            ->unique(ignoreRecord: true)
                            ->columnSpanFull(),
                        Textarea::make('excerpt')
                            ->label('Resumen')
                            ->helperText('Una o dos frases. Se ve en las tarjetas, en Google y al compartir por WhatsApp.')
                            ->required()
                            ->rows(2)
                            ->maxLength(280)
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label('Texto completo (opcional)')
                            ->helperText('Separe los párrafos con una línea en blanco.')
                            ->rows(10)
                            ->columnSpanFull(),
                    ]),

                Section::make('Foto y video')
                    ->columns(2)
                    ->schema([
                        PublicAssetUpload::image('image', 'images/novedades', watermark: false)
                            ->label('Foto principal')
                            ->helperText('Horizontal, mínimo 1200 px de ancho. Si no sube foto, se usa la del servicio relacionado.')
                            ->columnSpanFull(),
                        TextInput::make('image_alt')
                            ->label('Descripción de la foto')
                            ->maxLength(180)
                            ->columnSpanFull(),
                        PublicAssetUpload::video('video', 'videos/novedades')
                            ->label('Video corto (opcional)')
                            ->columnSpanFull(),
                    ]),

                Section::make('Botón de acción')
                    ->description('Por defecto lleva al servicio relacionado o a Contacto.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('cta_label')
                            ->label('Texto del botón')
                            ->placeholder('Ej.: Quiero esta oferta')
                            ->maxLength(60),
                        TextInput::make('cta_url')
                            ->label('Enlace del botón')
                            ->placeholder('/contacto o https://...')
                            ->helperText('Enlace del sitio (empieza por /) o una dirección https.')
                            ->rule('regex:#^(/(?!/)|https://)#i')
                            ->maxLength(255),
                    ]),

                Section::make('Publicación')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_published')
                            ->label('Publicada')
                            ->helperText('Apagada = borrador, nadie la ve.')
                            ->default(false),
                        TextInput::make('priority')
                            ->label('Prioridad')
                            ->numeric()
                            ->default(0)
                            ->helperText('Mayor número = aparece primero.'),
                        Grid::make(2)
                            ->columnSpanFull()
                            ->schema([
                                DateTimePicker::make('starts_at')
                                    ->label('Mostrar desde')
                                    ->seconds(false)
                                    ->helperText('Vacío = desde ya. También es la fecha que ve el visitante.'),
                                DateTimePicker::make('ends_at')
                                    ->label('Mostrar hasta')
                                    ->seconds(false)
                                    ->after('starts_at')
                                    ->helperText('Vacío = sin vencimiento. Las ofertas vencidas se ocultan solas.'),
                            ]),
                    ]),
            ]);
    }
}
