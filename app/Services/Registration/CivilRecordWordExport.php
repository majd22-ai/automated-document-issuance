<?php

namespace App\Services\Registration;

use App\Models\GovernmentService;
use App\Models\User;
use App\Services\MockCivilRegistry;
use RuntimeException;
use ZipArchive;

class CivilRecordWordExport
{
    public function build(array $record, ?array $image, bool $accountFields, ?User $account): string
    {
        $person = $record['person'];
        $roles = ['father' => 'أب', 'mother' => 'أم', 'son' => 'ابن', 'daughter' => 'ابنة', 'child' => 'فرد في الأسرة', 'brother' => 'أخ', 'sister' => 'أخت', 'sibling' => 'أخ أو أخت'];
        $states = ['active' => 'سارية', 'expired' => 'منتهية', 'inactive' => 'غير سارية', 'revoked' => 'ملغاة'];
        $service = MockCivilRegistry::SERVICE_FILTERS[$person->demo_service_code ?? ''] ?? null;
        $rows = [
            'مرجع القيد التجريبي' => $person->id,
            'فئة الخدمة التجريبية' => $service,
            'جوال المواطن في السجل' => $person->phone ?? null,
            'الاسم الكامل' => $person->name,
            'الرقم الوطني' => $person->national_id,
            'تاريخ الميلاد' => $person->birth_date,
            'مكان الميلاد' => $person->birth_place,
            'حالة القيد' => $person->complete ? 'مكتمل' : 'يحتاج إلى مراجعة',
            'مرجع الأسرة' => $person->family_reference,
            'صفة المواطن في الأسرة' => $roles[$person->family_role] ?? $person->family_role,
            'اسم الأب' => $person->father_name,
            'الرقم الوطني للأب' => $record['parentNationalIds']['father'] ?? null,
            'اسم الأم' => $person->mother_name,
            'الرقم الوطني للأم' => $record['parentNationalIds']['mother'] ?? null,
            'أفراد الأسرة' => $record['members']->map(fn ($member) => $member->name.' — '.($roles[$member->family_role] ?? $member->family_role))->implode("\n"),
            'رقم سجل الميلاد' => $record['birth']?->number,
            'رقم البطاقة' => $record['card']?->number,
            'حالة البطاقة' => $states[$record['card']?->status] ?? $record['card']?->status,
            'الوثائق المدنية التجريبية' => $record['civilDocuments']->map(fn ($document) => implode(' — ', [
                $document->document_type, $document->document_number, $states[$document->status] ?? $document->status,
                $document->issued_place ?: 'لا يوجد', $document->issued_at ?: 'لا يوجد',
            ]))->implode("\n"),
        ];
        if ($accountFields) {
            $rows = ['حالة حساب الدخول' => $account ? 'حساب مطابق للقيد' : 'لا يوجد حساب دخول مطابق لهذا القيد', 'اسم المستخدم' => $account?->username, 'البريد الإلكتروني لتسجيل الدخول' => $account?->email,
                'رقم الجوال المسجّل لتسجيل الدخول' => $account?->phone] + $rows;
            if (! $account) {
                $rows['عنوان تجريبي محجوز للقيد (غير مفعّل للدخول)'] = User::simulationEmail((int) $person->id);
            }
        }
        $table = '<w:tbl><w:tblPr><w:bidiVisual/><w:tblW w:w="10000" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="single" w:color="CCD8DE"/><w:left w:val="single" w:color="CCD8DE"/>'
            .'<w:bottom w:val="single" w:color="CCD8DE"/><w:right w:val="single" w:color="CCD8DE"/>'
            .'<w:insideH w:val="single" w:color="CCD8DE"/><w:insideV w:val="single" w:color="CCD8DE"/>'
            .'</w:tblBorders></w:tblPr><w:tblGrid><w:gridCol w:w="3200"/><w:gridCol w:w="6800"/></w:tblGrid>'
            .'<w:tr><w:trPr><w:tblHeader/></w:trPr>'.$this->cell('البيان', true).$this->cell('القيمة', true).'</w:tr>';
        foreach ($rows as $label => $value) {
            $table .= '<w:tr>'.$this->cell($label).$this->cell(filled($value) ? (string) $value : 'لا يوجد').'</w:tr>';
        }
        $table .= '</w:tbl>';

        $extension = $image ? ($image['mime'] === 'image/png' ? 'png' : 'jpg') : null;
        $serviceFieldsSection = $this->buildServiceFieldsSection($record, $account);
        $body = $this->paragraph('بيانات المواطن في السجل المدني التجريبي', 'Title')
            .$this->paragraph($person->name)
            .($image ? $this->portrait($image['path']) : $this->paragraph('الصورة الشخصية — لا يوجد'))
            .$table
            .$serviceFieldsSection;

        return $this->package($body, $extension, $image);
    }

    /**
     * Append a dedicated table containing every field required by the citizen's selected service.
     * Any value not present in the simulation database is explicitly marked "لا يوجد".
     */
    private function buildServiceFieldsSection(array $record, ?User $account): string
    {
        $person = $record['person'];
        $serviceCode = $person->demo_service_code ?? null;
        if (! filled($serviceCode)) {
            return '';
        }

        $govService = GovernmentService::where('code', $serviceCode)->first();
        if (! $govService) {
            return '';
        }

        $fields = is_array($govService->application_fields) ? $govService->application_fields : [];
        if ($fields === []) {
            return '';
        }

        $genderLabel = match ($person->gender ?? null) {
            'male' => 'ذكر',
            'female' => 'أنثى',
            default => null,
        };

        $previousDoc = $record['civilDocuments']?->first();
        $valueMap = [
            'full_name' => $person->name,
            'applicant_name' => $person->name,
            'child_name' => $person->name,
            'child_gender' => $genderLabel,
            'gender' => $genderLabel,
            'national_id' => $person->national_id,
            'head_national_id' => $person->national_id,
            'head_full_name' => $person->name,
            'owner_national_id' => $person->national_id,
            'birth_date' => $person->birth_date,
            'birth_gregorian' => $person->birth_date,
            'birth_place' => $person->birth_place,
            'nationality' => $person->nationality ?? $account?->nationality ?? 'يمني',
            'father_name' => $person->father_name,
            'father_national_id' => $record['parentNationalIds']['father'] ?? null,
            'mother_name' => $person->mother_name,
            'mother_national_id' => $record['parentNationalIds']['mother'] ?? null,
            'birth_record_number' => $record['birth']?->number,
            'birth_record_date' => $person->birth_date,
            'phone' => $account?->phone ?? ($person->phone ?? null),
            'email' => $account?->email,
            'residence_address' => $account?->national_address,
            'previous_document_id' => $previousDoc?->document_number ?? ($record['card']?->number),
            'lost_card_number' => $record['card']?->number,
            'login_identifier' => $person->national_id ?: $account?->username,
        ];

        $section = $this->paragraph('')
            .$this->paragraph('بيانات حقول الخدمة المطلوبة: '.$govService->name, 'Title')
            .'<w:tbl><w:tblPr><w:bidiVisual/><w:tblW w:w="10000" w:type="dxa"/><w:tblBorders>'
            .'<w:top w:val="single" w:color="CCD8DE"/><w:left w:val="single" w:color="CCD8DE"/>'
            .'<w:bottom w:val="single" w:color="CCD8DE"/><w:right w:val="single" w:color="CCD8DE"/>'
            .'<w:insideH w:val="single" w:color="CCD8DE"/><w:insideV w:val="single" w:color="CCD8DE"/>'
            .'</w:tblBorders></w:tblPr><w:tblGrid><w:gridCol w:w="3400"/><w:gridCol w:w="1400"/><w:gridCol w:w="5200"/></w:tblGrid>'
            .'<w:tr><w:trPr><w:tblHeader/></w:trPr>'
            .$this->cell('اسم الحقل', true)
            .$this->cell('إلزامي؟', true)
            .$this->cell('القيمة للإدخال', true)
            .'</w:tr>';

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }
            $key = (string) ($field['key'] ?? '');
            $label = (string) ($field['label'] ?? $key);
            $requiredLabel = ! empty($field['required']) ? 'مطلوب' : 'اختياري';
            $rawVal = $valueMap[$key] ?? null;
            $section .= '<w:tr>'
                .$this->cell($label)
                .$this->cell($requiredLabel)
                .$this->cell(filled($rawVal) ? (string) $rawVal : 'لا يوجد')
                .'</w:tr>';
        }

        return $section.'</w:tbl>';
    }

    private function cell(string $text, bool $heading = false): string
    {
        $content = implode('', array_map(fn ($line) => $this->paragraph($line), explode("\n", $text)));

        return '<w:tc><w:tcPr>'.($heading ? '<w:shd w:fill="E9F1F4"/>' : '').'</w:tcPr>'.$content.'</w:tc>';
    }

    private function paragraph(string $text, ?string $style = null): string
    {
        $rtl = preg_match('/\p{Arabic}/u', $text);
        $text = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');

        return '<w:p><w:pPr>'.($style ? '<w:pStyle w:val="'.$style.'"/>' : '').($rtl ? '<w:bidi/>' : '')
            .'<w:jc w:val="right"/></w:pPr><w:r>'.($rtl ? '<w:rPr><w:rtl/></w:rPr>' : '')
            .'<w:t xml:space="preserve">'.$text.'</w:t></w:r></w:p>';
    }

    private function portrait(string $path): string
    {
        [$width, $height] = getimagesize($path);
        $scale = min(2250000 / $width, 2250000 / $height);
        $x = max(1, (int) round($width * $scale));
        $y = max(1, (int) round($height * $scale));

        return '<w:p><w:pPr><w:jc w:val="right"/></w:pPr><w:r><w:drawing><wp:inline>'
            .'<wp:extent cx="'.$x.'" cy="'.$y.'"/><wp:docPr id="1" name="صورة المواطن"/>'
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic>'
            .'<pic:nvPicPr><pic:cNvPr id="0" name="Portrait"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="rId2"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$x.'" cy="'.$y.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            .'</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';
    }

    private function package(string $body, ?string $extension, ?array $image): string
    {
        $word = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $links = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $relationships = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $types = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>';
        $documentLinks = $relationships.'<Relationship Id="rId1" Type="'.$links.'/styles" Target="styles.xml"/>';
        if ($image) {
            $types .= '<Default Extension="'.$extension.'" ContentType="'.$image['mime'].'"/>';
            $documentLinks .= '<Relationship Id="rId2" Type="'.$links.'/image" Target="media/portrait.'.$extension.'"/>';
        }
        $parts = [
            '[Content_Types].xml' => $types.'</Types>',
            '_rels/.rels' => $relationships.'<Relationship Id="rId1" Type="'.$links.'/officeDocument" Target="word/document.xml"/></Relationships>',
            'word/_rels/document.xml.rels' => $documentLinks.'</Relationships>',
            'word/styles.xml' => '<w:styles xmlns:w="'.$word.'"><w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/>'
                .'<w:rPr><w:b/><w:bCs/><w:sz w:val="36"/><w:szCs w:val="36"/></w:rPr></w:style></w:styles>',
            'word/document.xml' => '<w:document xmlns:w="'.$word.'" xmlns:r="'.$links.'"'
                .' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
                .' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
                .'<w:body>'.$body.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="850" w:right="950" w:bottom="850" w:left="950"'
                .' w:header="0" w:footer="0" w:gutter="0"/></w:sectPr></w:body></w:document>',
        ];
        $path = tempnam(sys_get_temp_dir(), 'civil-word-');
        if ($path === false) {
            throw new RuntimeException('Unable to allocate the Word file.');
        }
        try {
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to open the Word package.');
            }
            foreach ($parts as $name => $xml) {
                $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8"?>'.$xml);
            }
            if ($image) {
                $zip->addFile($image['path'], 'word/media/portrait.'.$extension);
            }
            if (! $zip->close() || ($bytes = file_get_contents($path)) === false) {
                throw new RuntimeException('Unable to complete the Word package.');
            }

            return $bytes;
        } finally {
            unlink($path);
        }
    }
}
