<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithKurikulumFilter;
use App\Models\Cpmk;
use App\Models\MataKuliah;
use App\Models\MetodePenilaian;
use App\Models\SubCpmk;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use OpenSpout\Reader\XLSX\Reader;

class MetodePenilaianManager extends Component
{
    use WithFileUploads;
    use WithKurikulumFilter;

    public $confirmingItemAddEdit = false;

    public $confirmingImport = false;

    public $confirmingItemDeletion = false;

    public $file_import;

    public $penilaians;

    public $selected_id;

    public $kode_mk;

    public $kode_cpmk;

    public $kode_sub_cpmk;

    public $mbkm = 0;

    public $kehadiran = 0;

    public $tugas = 0;

    public $quiz = 0;

    public $uts = 0;

    public $uas = 0;

    public $praktik = 0;

    public $search = '';

    #[Locked]
    public $prodi;

    protected $rules = [
        'kode_mk' => 'required',
        'kode_cpmk' => 'required',
        'kode_sub_cpmk' => 'required',
        'mbkm' => 'nullable|numeric|min:0|max:100',
        'kehadiran' => 'nullable|numeric|min:0|max:100',
        'tugas' => 'nullable|numeric|min:0|max:100',
        'quiz' => 'nullable|numeric|min:0|max:100',
        'uts' => 'nullable|numeric|min:0|max:100',
        'uas' => 'nullable|numeric|min:0|max:100',
        'praktik' => 'nullable|numeric|min:0|max:100',
    ];

    public function getModelClass(): string
    {
        return MetodePenilaian::class;
    }

    public function getSearchableFields(): array
    {
        return ['kode_mk', 'kode_cpmk', 'kode_sub_cpmk'];
    }

    public function mount()
    {
        $this->prodi = Auth::user()->profil->prodi ?? null;
        $this->initKurikulumFilter();
    }

    public function render()
    {
        $penilaianQuery = MetodePenilaian::with(['mataKuliah'])->where('kurikulum_id', $this->kurikulumId);
        $mkQuery = MataKuliah::where('kurikulum_id', $this->kurikulumId);
        $cpmkQuery = Cpmk::where('kurikulum_id', $this->kurikulumId);
        $subQuery = SubCpmk::where('kurikulum_id', $this->kurikulumId);

        if (empty($this->prodi) || $this->prodi === 'Kosong') {
            $prodiFilter = function ($q) {
                $q->whereNull('prodi')->orWhere('prodi', '')->orWhere('prodi', 'Kosong');
            };
            $penilaianQuery->where($prodiFilter);
            $mkQuery->where($prodiFilter);
            $cpmkQuery->where($prodiFilter);
            $subQuery->where($prodiFilter);
        } else {
            $penilaianQuery->where('prodi', $this->prodi);
            $mkQuery->where('prodi', $this->prodi);
            $cpmkQuery->where('prodi', $this->prodi);
            $subQuery->where('prodi', $this->prodi);
        }

        $this->penilaians = $penilaianQuery->when($this->search, function ($query) {
            $query->whereHas('mataKuliah', function ($q) {
                $q->where(function ($subQ) {
                    $subQ->where('nama_mk', 'like', '%'.$this->search.'%')
                        ->orWhere('kode_mk', 'like', '%'.$this->search.'%');
                })->where('kurikulum_id', $this->kurikulumId);
            });
        })
            ->orderBy('kode_mk')
            ->get();

        return view('livewire.metode-penilaian-manager', [
            'list_mk' => $mkQuery->get(),
            'list_cpmk' => $cpmkQuery->get(),
            'list_sub_cpmk' => $subQuery->get(),
        ]);
    }

    public function save()
    {
        if (! Auth::user()->isKaprodiOrSetara() && ! $this->selected_id) {
            abort(403, 'Unauthorized to add new data');
        }

        $this->validate();

        $toZero = function ($value) {
            return (is_null($value) || $value === '') ? 0 : $value;
        };

        MetodePenilaian::updateOrCreate(['id' => $this->selected_id], [
            'kurikulum_id' => $this->kurikulumId,
            'kode_mk' => $this->kode_mk,
            'kode_cpmk' => $this->kode_cpmk,
            'kode_sub_cpmk' => $this->kode_sub_cpmk,
            'mbkm' => $toZero($this->mbkm),
            'kehadiran' => $toZero($this->kehadiran),
            'tugas' => $toZero($this->tugas),
            'quiz' => $toZero($this->quiz),
            'uts' => $toZero($this->uts),
            'uas' => $toZero($this->uas),
            'praktik' => $toZero($this->praktik),
            'prodi' => $this->prodi,
        ]);

        $this->confirmingItemAddEdit = false;
        $this->resetInputFields();
        session()->flash('message', 'Data bobot berhasil disimpan.');
    }

    public function showImportModal()
    {
        $this->reset('file_import');
        $this->confirmingImport = true;
    }

    public function importProses()
    {
        $this->validate(['file_import' => 'required|mimes:xlsx,xls|max:10240']);
        $reader = new Reader;
        $successCount = 0;

        try {
            $reader->open($this->file_import->getRealPath());
            DB::beginTransaction();

            $toZero = function ($val) {
                $clean = trim((string) $val);

                return ($clean === '' || ! is_numeric($clean)) ? 0 : $clean;
            };

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $index => $row) {
                    if ($index === 1) {
                        continue;
                    }
                    $cells = $row->toArray();

                    $mk = isset($cells[1]) ? trim((string) $cells[1]) : null;
                    $cpmk = isset($cells[2]) ? trim((string) $cells[2]) : null;
                    $sub = isset($cells[3]) ? trim((string) $cells[3]) : null;
                    $isNers = ($this->prodi === 'Profesi Ners');
                    $f_prodi = $isNers ? (isset($cells[9]) ? trim((string) $cells[9]) : $this->prodi) : (isset($cells[11]) ? trim((string) $cells[11]) : $this->prodi);

                    if ($mk && $sub) {
                        MetodePenilaian::updateOrCreate(
                            [
                                'kode_mk' => $mk,
                                'kode_cpmk' => $cpmk,
                                'kode_sub_cpmk' => $sub,
                                'prodi' => $f_prodi,
                                'kurikulum_id' => $this->kurikulumId,
                            ],
                            $isNers ? [
                                'mbkm' => $toZero($cells[4] ?? 0),
                                'kehadiran' => $toZero($cells[5] ?? 0),
                                'tugas' => $toZero($cells[6] ?? 0),
                                'quiz' => 0,
                                'uts' => $toZero($cells[7] ?? 0),
                                'uas' => 0,
                                'praktik' => $toZero($cells[8] ?? 0),
                            ] : [
                                'mbkm' => $toZero($cells[4] ?? 0),
                                'kehadiran' => $toZero($cells[5] ?? 0),
                                'tugas' => $toZero($cells[6] ?? 0),
                                'quiz' => $toZero($cells[7] ?? 0),
                                'uts' => $toZero($cells[8] ?? 0),
                                'uas' => $toZero($cells[9] ?? 0),
                                'praktik' => $toZero($cells[10] ?? 0),
                            ]
                        );
                        $successCount++;
                    }
                }
            }
            DB::commit();
            $this->confirmingImport = false;
            session()->flash('message', "Berhasil mengimport $successCount data.");
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            session()->flash('error', 'Gagal Import: '.$e->getMessage());
        } finally {
            $reader->close();
        }
    }

    public function downloadTemplate()
    {
        return \App\Helpers\ExcelExportHelper::exportTable('metode_penilaian', $this->prodi, $this->kurikulumId);
    }

    public function showModal()
    {
        $this->resetInputFields();
        $this->confirmingItemAddEdit = true;
    }

    private function resetInputFields()
    {
        $this->kode_mk = '';
        $this->kode_cpmk = '';
        $this->kode_sub_cpmk = '';
        $this->mbkm = 0;
        $this->kehadiran = 0;
        $this->tugas = 0;
        $this->quiz = 0;
        $this->uts = 0;
        $this->uas = 0;
        $this->praktik = 0;
        $this->selected_id = null;
    }

    public function edit($id)
    {
        $query = MetodePenilaian::where('kurikulum_id', $this->kurikulumId);
        if (empty($this->prodi) || $this->prodi === 'Kosong') {
            $query->where(function ($q) {
                $q->whereNull('prodi')->orWhere('prodi', '')->orWhere('prodi', 'Kosong');
            });
        } else {
            $query->where('prodi', $this->prodi);
        }
        $item = $query->findOrFail($id);
        $this->selected_id = $id;
        $this->kode_mk = $item->kode_mk;
        $this->kode_cpmk = $item->kode_cpmk;
        $this->kode_sub_cpmk = $item->kode_sub_cpmk;
        $this->mbkm = $item->mbkm;
        $this->kehadiran = $item->kehadiran;
        $this->tugas = $item->tugas;
        $this->quiz = $item->quiz;
        $this->uts = $item->uts;
        $this->uas = $item->uas;
        $this->praktik = $item->praktik;
        $this->confirmingItemAddEdit = true;
    }

    public function confirmDelete($id)
    {
        if (! Auth::user()->isKaprodiOrSetara()) {
            abort(403, 'Unauthorized');
        }
        $this->selected_id = $id;
        $this->confirmingItemDeletion = true;
    }

    public function delete()
    {
        if (! Auth::user()->isKaprodiOrSetara()) {
            abort(403, 'Unauthorized');
        }
        $query = MetodePenilaian::where('kurikulum_id', $this->kurikulumId);
        if (empty($this->prodi) || $this->prodi === 'Kosong') {
            $query->where(function ($q) {
                $q->whereNull('prodi')->orWhere('prodi', '')->orWhere('prodi', 'Kosong');
            });
        } else {
            $query->where('prodi', $this->prodi);
        }
        $query->findOrFail($this->selected_id)->delete();
        $this->confirmingItemDeletion = false;
        session()->flash('message', 'Data berhasil dihapus.');
    }

    public function getComponentLabels(): array
    {
        if ($this->prodi === 'S1 Farmasi' || $this->prodi === 'Profesi Apoteker') {
            return [
                'mbkm' => 'Kampus Berdampak',
                'kehadiran' => 'Partisipasi',
                'tugas' => 'Tugas',
                'quiz' => 'Quiz',
                'uts' => 'Ujian Teori',
                'uas' => 'Unjuk Kerja Praktik',
                'praktik' => 'Ujian Praktik',
            ];
        }

        if ($this->prodi === 'S1 Kebidanan' || $this->prodi === 'D4 Keperawatan Anestesiologi') {
            return [
                'mbkm' => 'Kampus Berdampak',
                'kehadiran' => 'Keaktifan',
                'tugas' => 'Tugas',
                'quiz' => 'Quiz',
                'uts' => 'Evaluasi 1',
                'uas' => 'Evaluasi 2',
                'praktik' => 'Praktik/ Unjuk Kerja',
            ];
        }

        if ($this->prodi === 'S1 Hukum') {
            return [
                'mbkm' => 'Kampus Berdampak',
                'kehadiran' => 'Partisipasi',
                'tugas' => 'Observasi',
                'quiz' => 'Unjuk Kerja',
                'uts' => 'UTS',
                'uas' => 'UAS',
                'praktik' => 'Tes Lisan',
            ];
        }

        if ($this->prodi === 'Profesi Ners') {
            return [
                'mbkm' => 'Kampus Berdampak',
                'kehadiran' => 'Partisipasi - Analisis',
                'tugas' => 'Observasi',
                'uts' => 'Tes Tulis',
                'praktik' => 'Praktik/ Unjuk Kerja',
            ];
        }

        return [
            'mbkm' => 'Kampus Berdampak',
            'kehadiran' => 'Keaktifan',
            'tugas' => 'Tugas',
            'quiz' => 'Quiz',
            'uts' => 'UTS',
            'uas' => 'UAS',
            'praktik' => 'Praktik',
        ];
    }
}
