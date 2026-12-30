<?php

namespace Tests\Feature;

use App\Support\ReleaseHistoryRepository;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ReleaseHistoryCommandTest extends TestCase
{
    public function test_source_controlled_history_contains_the_required_release_sequence(): void
    {
        if (! class_exists(ReleaseHistoryRepository::class)) {
            $this->fail('ReleaseHistoryRepository has not been implemented.');
        }

        $repository = app(ReleaseHistoryRepository::class);
        $releases = $repository->all();

        $this->assertSame('0.96.0', $repository->version());
        $this->assertSame('0.96.0', $repository->current()['version']);
        $this->assertSame(
            ['0.96.0', '0.95.0', '0.94.0', '0.93.1', '0.93.0', '0.92.0', '0.91.0', '0.90.0', '0.89.0', '0.88.0', '0.87.0', '0.86.2', '0.86.1', '0.86.0', '0.85.2', '0.85.1', '0.85.0', '0.84.0', '0.83.0', '0.82.0', '0.81.0', '0.80.0', '0.79.0', '0.78.0', '0.77.0', '0.76.0', '0.75.1', '0.75.0', '0.74.0', '0.73.0', '0.72.0', '0.71.0', '0.70.0', '0.69.0', '0.68.1', '0.67.1', '0.67.0', '0.66.1', '0.66.0', '0.65.0', '0.64.3', '0.64.2', '0.64.1', '0.64.0', '0.63.2', '0.63.1', '0.63.0', '0.62.0', '0.61.1', '0.61.0', '0.60.0', '0.59.0', '0.58.3', '0.58.2', '0.58.1', '0.58.0', '0.57.0', '0.54.1', '0.54.0', '0.52.0', '0.51.3', '0.51.2', '0.51.1', '0.51.0', '0.50.4', '0.50.3', '0.50.2', '0.50.1', '0.50.0', '0.49.4', '0.49.3', '0.49.2', '0.49.1', '0.49.0', '0.48.3', '0.48.2', '0.48.1', '0.48.0', '0.47.5', '0.47.4', '0.47.3', '0.47.2', '0.47.1', '0.47.0', '0.46.2', '0.46.1', '0.46.0', '0.45.9', '0.45.8', '0.45.7', '0.45.6', '0.45.5', '0.45.4', '0.45.3', '0.45.2', '0.45.1', '0.45.0', '0.44.0', '0.43.11', '0.43.10', '0.43.9', '0.43.8', '0.43.7', '0.43.6', '0.43.5', '0.43.4', '0.43.3', '0.43.2', '0.43.1', '0.43.0', '0.42.11', '0.42.10', '0.42.9', '0.42.8', '0.42.7', '0.42.6', '0.42.5', '0.42.4', '0.42.3', '0.42.2', '0.42.1', '0.42.0', '0.41.7', '0.41.6', '0.41.5', '0.41.4', '0.41.3', '0.41.2', '0.41.1', '0.41.0', '0.40.7', '0.40.6', '0.40.5', '0.40.4', '0.40.3', '0.40.2', '0.40.1', '0.40.0', '0.39.13', '0.39.12', '0.39.11', '0.39.10', '0.39.9', '0.39.8', '0.39.7', '0.39.6', '0.39.5', '0.39.4', '0.39.3', '0.39.2', '0.39.1', '0.39.0', '0.38.9', '0.38.8', '0.38.7', '0.38.6', '0.38.5', '0.38.4', '0.38.3', '0.38.2', '0.38.1', '0.38.0', '0.37.11', '0.37.10', '0.37.9', '0.37.8', '0.37.7', '0.37.6', '0.37.5', '0.37.4', '0.37.3', '0.37.2', '0.37.1', '0.37.0', '0.36.2', '0.36.1', '0.36.0', '0.35.1', '0.35.0', '0.34.4', '0.34.3', '0.34.2', '0.34.1', '0.34.0', '0.33.7', '0.33.6', '0.33.5', '0.33.4', '0.33.3', '0.33.2', '0.33.1', '0.33.0', '0.32.14', '0.32.13', '0.32.12', '0.32.11', '0.32.10', '0.32.9', '0.32.8', '0.32.7', '0.32.6', '0.32.5', '0.32.4', '0.32.3', '0.32.2', '0.32.1', '0.32.0', '0.31.12', '0.31.11', '0.31.10', '0.31.9', '0.31.8', '0.31.7', '0.31.6', '0.31.5', '0.31.4', '0.31.3', '0.31.2', '0.31.1', '0.31.0', '0.30.0', '0.29.0', '0.28.0', '0.27.2', '0.27.1', '0.27.0', '0.26.1', '0.26.0', '0.25.9', '0.25.8', '0.25.7', '0.25.6', '0.25.5', '0.25.4', '0.25.3', '0.25.2', '0.25.1', '0.25.0', '0.24.1', '0.24.0', '0.23.1', '0.23.0', '0.22.0', '0.21.1', '0.21.0', '0.20.0', '0.19.4', '0.19.3', '0.19.2', '0.19.1', '0.19.0', '0.18.2', '0.18.1', '0.18.0', '0.17.0', '0.16.3', '0.16.1', '0.16.0', '0.15.0', '0.14.0', '0.13.1', '0.13.0', '0.12.1', '0.12.0', '0.11.0', '0.10.0', '0.9.2', '0.9.1', '0.9.0', '0.8.3', '0.8.2', '0.8.1', '0.8.0', '0.7.1', '0.7.0', '0.6.1', '0.6.0', '0.5.0', '0.4.2', '0.4.1', '0.4.0', '0.3.0', '0.2.1', '0.2.0', '0.1.0'],
            array_column($releases, 'version'),
        );
        $this->assertSame('2026-12-30', $releases[0]['date']);
        $this->assertSame('2026-12-29', $releases[1]['date']);
        $this->assertSame('2026-12-29', $releases[2]['date']);
        $this->assertSame('2026-12-22', $releases[3]['date']);
        $this->assertSame('2026-12-21', $releases[4]['date']);
        $this->assertSame('2026-12-16', $releases[5]['date']);
        $this->assertSame('2026-12-15', $releases[6]['date']);
        $this->assertSame('2026-12-12', $releases[7]['date']);
        $this->assertSame('2026-12-12', $releases[8]['date']);
        $this->assertSame('2026-12-12', $releases[9]['date']);
        $this->assertSame('2026-12-10', $releases[10]['date']);
        $this->assertSame('2026-12-09', $releases[11]['date']);
        $this->assertSame('2026-12-03', $releases[12]['date']);
        $this->assertSame('2026-12-03', $releases[13]['date']);
        $this->assertSame('2026-12-03', $releases[14]['date']);
        $this->assertSame('2026-12-01', $releases[15]['date']);
        $this->assertSame('2026-12-01', $releases[16]['date']);
        $this->assertSame('2026-12-01', $releases[17]['date']);
        $this->assertSame('2026-11-30', $releases[18]['date']);
        $this->assertSame('2026-11-29', $releases[19]['date']);
        $this->assertSame('2026-11-29', $releases[20]['date']);
        $this->assertSame('2026-11-28', $releases[21]['date']);
        $this->assertSame('2026-11-28', $releases[22]['date']);
        $this->assertSame('2026-11-24', $releases[23]['date']);
        $this->assertSame('2026-11-24', $releases[24]['date']);
        $this->assertSame('2026-11-24', $releases[25]['date']);
        $this->assertSame('2026-11-24', $releases[26]['date']);
        $this->assertSame('2026-11-23', $releases[27]['date']);
        $this->assertSame('2026-11-23', $releases[28]['date']);
        $this->assertSame('2026-11-22', $releases[29]['date']);
        $this->assertSame('2026-11-22', $releases[30]['date']);
        $this->assertSame('2026-11-22', $releases[31]['date']);
        $this->assertSame('2026-11-17', $releases[32]['date']);
        $this->assertSame('2026-11-17', $releases[33]['date']);
        $this->assertSame('2026-11-17', $releases[34]['date']);
        $this->assertSame('2026-11-17', $releases[35]['date']);
        $this->assertSame('2026-11-16', $releases[36]['date']);
        $this->assertSame('2026-11-16', $releases[37]['date']);
        $this->assertSame('2026-11-16', $releases[38]['date']);
        $this->assertSame('2026-11-15', $releases[39]['date']);
        $this->assertSame('2026-11-14', $releases[40]['date']);
        $this->assertSame('2026-11-14', $releases[41]['date']);
        $this->assertSame('2026-11-14', $releases[42]['date']);
        $this->assertSame('2026-11-14', $releases[43]['date']);
        $this->assertSame('2026-11-14', $releases[44]['date']);
        $this->assertSame('2026-11-14', $releases[45]['date']);
        $this->assertSame('2026-11-13', $releases[46]['date']);
        $this->assertSame('2026-11-12', $releases[47]['date']);
        $this->assertSame('2026-11-12', $releases[48]['date']);
        $this->assertSame('2026-11-12', $releases[49]['date']);
        $this->assertSame('2026-11-11', $releases[50]['date']);
        $this->assertSame('2026-11-09', $releases[51]['date']);
        $this->assertSame('2026-11-09', $releases[52]['date']);
        $this->assertSame('2026-11-09', $releases[53]['date']);
        $this->assertSame('2026-11-08', $releases[54]['date']);
        $this->assertSame('2026-11-08', $releases[55]['date']);
        $this->assertSame('2026-11-06', $releases[56]['date']);
        $this->assertSame('2026-11-06', $releases[57]['date']);
        $this->assertSame('2026-11-05', $releases[58]['date']);
        $this->assertSame('2026-11-05', $releases[59]['date']);
        $this->assertSame('2026-11-05', $releases[60]['date']);
        $this->assertSame('2026-11-04', $releases[61]['date']);
        $this->assertSame('2026-11-04', $releases[62]['date']);
        $this->assertSame('2026-11-04', $releases[63]['date']);
        $this->assertSame('2026-11-04', $releases[64]['date']);
        $this->assertSame('2026-11-04', $releases[65]['date']);
        $this->assertSame('2026-11-04', $releases[66]['date']);
        $this->assertSame('2026-11-04', $releases[67]['date']);
        $this->assertSame('2026-11-04', $releases[68]['date']);
        $this->assertSame('2026-11-04', $releases[69]['date']);
        $this->assertSame('2026-11-04', $releases[70]['date']);
        $this->assertSame('2026-11-04', $releases[71]['date']);
        $this->assertSame('2026-11-04', $releases[72]['date']);
        $this->assertSame('2026-11-04', $releases[73]['date']);
        $this->assertSame('2026-11-04', $releases[74]['date']);
        $this->assertSame('2026-11-04', $releases[75]['date']);
        $this->assertSame('2026-11-04', $releases[76]['date']);
        $this->assertSame('2026-11-03', $releases[77]['date']);
        $this->assertSame('2026-11-03', $releases[78]['date']);
        $this->assertSame('2026-11-03', $releases[79]['date']);
        $this->assertSame('2026-11-03', $releases[80]['date']);
        $this->assertSame('2026-11-03', $releases[81]['date']);
        $this->assertSame('2026-11-03', $releases[82]['date']);
        $this->assertSame('2026-11-03', $releases[83]['date']);
        $this->assertSame('2026-11-03', $releases[84]['date']);
        $this->assertSame('2026-11-03', $releases[85]['date']);
        $this->assertSame('2026-11-02', $releases[86]['date']);
        $this->assertSame('2026-11-02', $releases[87]['date']);
        $this->assertSame('2026-10-30', $releases[88]['date']);
        $this->assertSame('2026-10-30', $releases[89]['date']);
        $this->assertSame('2026-10-30', $releases[90]['date']);
        $this->assertSame('2026-10-30', $releases[91]['date']);
        $this->assertSame('2026-10-30', $releases[92]['date']);
        $this->assertSame('2026-10-30', $releases[93]['date']);
        $this->assertSame('2026-10-30', $releases[94]['date']);
        $this->assertSame('2026-10-30', $releases[95]['date']);
        $this->assertSame('2026-10-30', $releases[96]['date']);
        $this->assertSame('2026-10-30', $releases[97]['date']);
        $this->assertSame('2026-10-29', $releases[98]['date']);
        $this->assertSame('2026-10-29', $releases[99]['date']);
        $this->assertSame('2026-10-29', $releases[100]['date']);
        $this->assertSame('2026-10-29', $releases[101]['date']);
        $this->assertSame('2026-10-29', $releases[102]['date']);
        $this->assertSame('2026-10-29', $releases[103]['date']);
        $this->assertSame('2026-10-29', $releases[104]['date']);
        $this->assertSame('2026-10-29', $releases[105]['date']);
        $this->assertSame('2026-10-29', $releases[106]['date']);
        $this->assertSame('2026-10-29', $releases[107]['date']);
        $this->assertSame('2026-10-29', $releases[108]['date']);
        $this->assertSame('2026-10-29', $releases[109]['date']);
        $this->assertSame('2026-10-28', $releases[110]['date']);
        $this->assertSame('2026-10-28', $releases[111]['date']);
        $this->assertSame('2026-10-28', $releases[112]['date']);
        $this->assertSame('2026-10-28', $releases[113]['date']);
        $this->assertSame('2026-10-28', $releases[114]['date']);
        $this->assertSame('2026-10-28', $releases[115]['date']);
        $this->assertSame('2026-10-28', $releases[116]['date']);
        $this->assertSame('2026-10-28', $releases[117]['date']);
        $this->assertSame('2026-10-28', $releases[118]['date']);
        $this->assertSame('2026-10-28', $releases[119]['date']);
        $this->assertSame('2026-10-28', $releases[120]['date']);
        $this->assertSame('2026-10-28', $releases[121]['date']);
        $this->assertSame('2026-10-27', $releases[122]['date']);
        $this->assertSame('2026-10-27', $releases[123]['date']);
        $this->assertSame('2026-10-27', $releases[124]['date']);
        $this->assertSame('2026-10-27', $releases[125]['date']);
        $this->assertSame('2026-10-27', $releases[126]['date']);
        $this->assertSame('2026-10-27', $releases[127]['date']);
        $this->assertSame('2026-10-27', $releases[128]['date']);
        $this->assertSame('2026-10-27', $releases[129]['date']);
        $this->assertSame('2026-10-27', $releases[130]['date']);
        $this->assertSame('2026-10-27', $releases[131]['date']);
        $this->assertSame('2026-10-27', $releases[132]['date']);
        $this->assertSame('2026-10-27', $releases[133]['date']);
        $this->assertSame('2026-10-27', $releases[134]['date']);
        $this->assertSame('2026-10-27', $releases[135]['date']);
        $this->assertSame('2026-10-27', $releases[136]['date']);
        $this->assertSame('2026-10-27', $releases[137]['date']);
        $this->assertSame('2026-10-27', $releases[138]['date']);
        $this->assertSame('2026-10-27', $releases[139]['date']);
        $this->assertSame('2026-10-27', $releases[140]['date']);
        $this->assertSame('2026-10-08', $releases[141]['date']);
        $this->assertSame('2026-09-30', $releases[142]['date']);
        $this->assertSame('2026-09-29', $releases[143]['date']);
        $this->assertSame('2026-09-29', $releases[144]['date']);
        $this->assertSame('2026-09-29', $releases[145]['date']);
        $this->assertSame('2026-09-29', $releases[146]['date']);
        $this->assertSame('2026-09-29', $releases[147]['date']);
        $this->assertSame('2026-09-29', $releases[148]['date']);
        $this->assertSame('2026-09-29', $releases[149]['date']);
        $this->assertSame('2026-09-29', $releases[150]['date']);
        $this->assertSame('2026-09-29', $releases[151]['date']);
        $this->assertSame('2026-09-29', $releases[152]['date']);
        $this->assertSame('2026-09-29', $releases[153]['date']);
        $this->assertSame('2026-09-29', $releases[154]['date']);
        $this->assertSame('2026-09-29', $releases[155]['date']);
        $this->assertSame('2026-09-29', $releases[156]['date']);
        $this->assertSame('2026-09-29', $releases[157]['date']);
        $this->assertSame('2026-09-29', $releases[158]['date']);
        $this->assertSame('2026-09-29', $releases[159]['date']);
        $this->assertSame('2026-09-29', $releases[160]['date']);
        $this->assertSame('2026-09-29', $releases[161]['date']);
        $this->assertSame('2026-09-28', $releases[162]['date']);
        $this->assertSame('2026-09-28', $releases[163]['date']);
        $this->assertSame('2026-09-28', $releases[164]['date']);
        $this->assertSame('2026-09-28', $releases[165]['date']);
        $this->assertSame('2026-09-28', $releases[166]['date']);
        $this->assertSame('2026-09-28', $releases[167]['date']);
        $this->assertSame('2026-09-28', $releases[168]['date']);
        $this->assertSame('2026-09-28', $releases[169]['date']);
        $this->assertSame('2026-09-28', $releases[170]['date']);
        $this->assertSame('2026-09-28', $releases[171]['date']);
        $this->assertSame('2026-09-28', $releases[172]['date']);
        $this->assertSame('2026-09-28', $releases[173]['date']);
        $this->assertSame('2026-09-25', $releases[174]['date']);
        $this->assertSame('2026-09-25', $releases[175]['date']);
        $this->assertSame('2026-09-25', $releases[176]['date']);
        $this->assertSame('2026-09-24', $releases[177]['date']);
        $this->assertSame('2026-09-24', $releases[178]['date']);
        $this->assertSame('2026-09-24', $releases[179]['date']);
        $this->assertSame('2026-09-24', $releases[180]['date']);
        $this->assertSame('2026-09-24', $releases[181]['date']);
        $this->assertSame('2026-09-24', $releases[182]['date']);
        $this->assertSame('2026-09-24', $releases[183]['date']);
        $this->assertSame('2026-09-23', $releases[184]['date']);
        $this->assertSame('2026-09-23', $releases[185]['date']);
        $this->assertSame('2026-09-23', $releases[186]['date']);
        $this->assertSame('2026-09-23', $releases[187]['date']);
        $this->assertSame('2026-09-23', $releases[188]['date']);
        $this->assertSame('2026-09-23', $releases[189]['date']);
        $this->assertSame('2026-09-14', $releases[190]['date']);
        $this->assertSame('2026-09-13', $releases[191]['date']);
        $this->assertSame('2026-09-12', $releases[192]['date']);
        $this->assertSame('2026-09-12', $releases[193]['date']);
        $this->assertSame('2026-09-12', $releases[194]['date']);
        $this->assertSame('2026-09-12', $releases[195]['date']);
        $this->assertSame('2026-09-12', $releases[196]['date']);
        $this->assertSame('2026-09-12', $releases[197]['date']);
        $this->assertSame('2026-09-12', $releases[198]['date']);
        $this->assertSame('2026-09-12', $releases[199]['date']);
        $this->assertSame('2026-09-12', $releases[200]['date']);
        $this->assertSame('2026-09-12', $releases[201]['date']);
        $this->assertSame('2026-09-12', $releases[202]['date']);
        $this->assertSame('2026-09-06', $releases[203]['date']);
        $this->assertSame('2026-09-06', $releases[204]['date']);
        $this->assertSame('2026-09-06', $releases[205]['date']);
        $this->assertSame('2026-09-03', $releases[206]['date']);
        $this->assertSame('2026-08-30', $releases[207]['date']);
        $this->assertSame('2026-08-29', $releases[208]['date']);
        $this->assertSame('2026-08-29', $releases[209]['date']);
        $this->assertSame('2026-08-29', $releases[210]['date']);
        $this->assertSame('2026-08-29', $releases[211]['date']);
        $this->assertSame('2026-08-29', $releases[212]['date']);
        $this->assertSame('2026-08-29', $releases[213]['date']);
        $this->assertSame('2026-08-29', $releases[214]['date']);
        $this->assertSame('2026-08-29', $releases[215]['date']);
        $this->assertSame('2026-08-29', $releases[216]['date']);
        $this->assertSame('2026-08-28', $releases[217]['date']);
        $this->assertSame('2026-08-28', $releases[218]['date']);
        $this->assertSame('2026-08-28', $releases[219]['date']);
        $this->assertSame('2026-08-28', $releases[220]['date']);
        $this->assertSame('2026-08-28', $releases[221]['date']);
        $this->assertSame('2026-08-28', $releases[222]['date']);
        $this->assertSame('2026-08-28', $releases[223]['date']);
        $this->assertSame('2026-08-28', $releases[224]['date']);
        $this->assertSame('2026-08-28', $releases[225]['date']);
        $this->assertSame('2026-08-28', $releases[226]['date']);
        $this->assertSame('2026-08-25', $releases[227]['date']);
        $this->assertSame('2026-08-25', $releases[228]['date']);
        $this->assertSame('2026-08-25', $releases[229]['date']);
        $this->assertSame('2026-08-25', $releases[230]['date']);
        $this->assertSame('2026-08-25', $releases[231]['date']);
        $this->assertSame('2026-08-25', $releases[232]['date']);
        $this->assertSame('2026-08-25', $releases[233]['date']);
        $this->assertSame('2026-08-24', $releases[234]['date']);
        $this->assertSame('2026-08-24', $releases[235]['date']);
        $this->assertSame('2026-08-24', $releases[236]['date']);
        $this->assertSame('2026-08-24', $releases[237]['date']);
        $this->assertSame('2026-08-24', $releases[238]['date']);
        $this->assertSame('2026-08-24', $releases[239]['date']);
        $this->assertSame('2026-08-23', $releases[240]['date']);
        $this->assertSame('2026-08-22', $releases[241]['date']);
        $this->assertSame('2026-08-22', $releases[242]['date']);
        $this->assertSame('2026-08-22', $releases[243]['date']);
        $this->assertSame('2026-08-20', $releases[244]['date']);
        $this->assertSame('2026-08-20', $releases[245]['date']);
        $this->assertSame('2026-08-20', $releases[246]['date']);
        $this->assertSame('2026-08-20', $releases[247]['date']);
        $this->assertSame('2026-08-20', $releases[248]['date']);
        $this->assertSame('2026-08-20', $releases[249]['date']);
        $this->assertSame('2026-08-20', $releases[250]['date']);
        $this->assertSame('2026-08-20', $releases[251]['date']);
        $this->assertSame('2026-08-20', $releases[252]['date']);
        $this->assertSame('2026-08-20', $releases[253]['date']);
        $this->assertSame('2026-08-19', $releases[254]['date']);
        $this->assertSame('2026-08-19', $releases[255]['date']);
        $this->assertSame('2026-08-19', $releases[256]['date']);
        $this->assertSame('2026-08-19', $releases[257]['date']);
        $this->assertSame('2026-08-14', $releases[258]['date']);
        $this->assertSame('2026-08-14', $releases[259]['date']);
        $this->assertSame('2026-08-11', $releases[260]['date']);
        $this->assertSame('2026-08-10', $releases[261]['date']);
        $this->assertSame('2026-08-10', $releases[262]['date']);
        $this->assertSame('2026-08-10', $releases[263]['date']);
        $this->assertSame('2026-08-09', $releases[264]['date']);
        $this->assertSame('2026-08-09', $releases[265]['date']);
        $this->assertSame('2026-08-09', $releases[266]['date']);
        $this->assertSame('2026-08-08', $releases[267]['date']);
        $this->assertSame('2026-08-07', $releases[268]['date']);
        $this->assertSame('2026-08-06', $releases[269]['date']);
        $this->assertSame('2026-08-05', $releases[270]['date']);
        $this->assertSame('2026-08-05', $releases[271]['date']);
        $this->assertSame('2026-08-05', $releases[272]['date']);
        $this->assertSame('2026-07-28', $releases[273]['date']);
        $this->assertSame('2026-07-27', $releases[274]['date']);
        $this->assertSame('2026-07-27', $releases[275]['date']);
        $this->assertSame('2026-07-27', $releases[276]['date']);
        $this->assertSame('2026-07-27', $releases[277]['date']);
        $this->assertSame('2026-07-24', $releases[278]['date']);
        $this->assertSame('2026-07-24', $releases[279]['date']);
        $this->assertSame('2026-07-24', $releases[280]['date']);
        $this->assertSame('2026-07-24', $releases[281]['date']);
        $this->assertSame('2026-07-24', $releases[282]['date']);
        $this->assertSame('2026-07-24', $releases[283]['date']);
        $this->assertSame('2026-07-24', $releases[284]['date']);

        foreach (array_slice($releases, 277) as $release) {
            $this->assertStringContainsString('reconstructed from merged pull request', $release['provenance']);
        }

        $current = $repository->current();
        $this->assertSame('stable', $current['channel']);
        $this->assertSame('minor', $current['type']);
        $this->assertSame(
            [
                [
                    'label' => 'Issue #1147',
                    'url' => 'https://github.com/APESCIC/MyAPES-Account/issues/1147',
                ],
                [
                    'label' => 'Pull request #1185',
                    'url' => 'https://github.com/APESCIC/MyAPES-Account/pull/1185',
                ],
            ],
            $current['references'],
        );
        $currentText = strtolower(json_encode($current, JSON_THROW_ON_ERROR));
        foreach ([
            'live chat plugin',
            'privacy notice',
            'pull request #1185',
            'issue #1147',
        ] as $requiredReleaseText) {
            $this->assertStringContainsString($requiredReleaseText, $currentText);
        }

        $desertRelease = collect($releases)->firstWhere('version', '0.16.0');
        $this->assertSame('minor', $desertRelease['type']);
        $desertText = strtolower(json_encode($desertRelease, JSON_THROW_ON_ERROR));
        foreach ([
            'desert',
            'spike',
            'bearded dragon',
            'cartoon',
            'dismissible',
            'no database migration',
            'local browser preference',
            'issue #47',
        ] as $requiredReleaseText) {
            $this->assertStringContainsString($requiredReleaseText, $desertText);
        }
        $this->assertStringNotContainsString('pull request', $desertText);

        $apesCicRelease = collect($releases)->firstWhere('version', '0.13.0');
        $this->assertSame('minor', $apesCicRelease['type']);
        $this->assertSame(
            [[
                'label' => 'Issue #12',
                'url' => 'https://github.com/APESCIC/MyAPES-Account/issues/12',
            ]],
            $apesCicRelease['references'],
        );
        $this->assertStringContainsString(
            'database recovery',
            strtolower(implode(' ', $apesCicRelease['known_limitations'])),
        );

        $phaseB = collect($releases)->firstWhere('version', '0.8.0');
        $this->assertStringContainsString(
            'issue #11',
            strtolower(implode(' ', $phaseB['known_limitations'])),
        );
        $this->assertStringContainsString(
            'issue #19',
            strtolower(implode(' ', $phaseB['known_limitations'])),
        );
        $this->assertStringNotContainsString(
            'pull request',
            strtolower(json_encode($phaseB, JSON_THROW_ON_ERROR)),
        );
    }

    public function test_validation_command_accepts_the_bootstrap_history(): void
    {
        $this->artisan('myapes:changelog-validate')
            ->expectsOutputToContain('Release history is valid at v0.96.0')
            ->assertSuccessful();
    }

    public function test_validation_command_treats_a_base_without_release_files_as_bootstrap(): void
    {
        $rootCommit = new Process(
            ['git', 'rev-list', '--max-parents=0', 'HEAD'],
            base_path(),
        );
        $rootCommit->mustRun();

        $this->artisan('myapes:changelog-validate', ['--base-ref' => trim($rootCommit->getOutput())])
            ->expectsOutputToContain('Base release contract is absent; structural validation only.')
            ->assertSuccessful();
    }

    public function test_validation_command_rejects_an_unknown_base_ref(): void
    {
        $this->artisan('myapes:changelog-validate', ['--base-ref' => 'refs/heads/not-a-real-release-base'])
            ->expectsOutputToContain('Unable to resolve base ref')
            ->assertFailed();
    }
}
